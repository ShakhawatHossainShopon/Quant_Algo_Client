<?php
declare(strict_types=1);

class ManualWorkspaceController
{
    private Database $db;
    private const SETTING_KEY = 'manual_daily_workspace_state';
    private const ALLOWED_BIAS = ['up', 'down', 'neutral'];
    private const ALLOWED_STATUS = ['pending', 'interested', 'not_interested', 'traded'];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function tradingDayInfo(?int $nowUnix = null): array
    {
        $now = $nowUnix ?? time();
        $tz = new DateTimeZone('Asia/Dhaka');
        $dt = (new DateTimeImmutable('@' . $now))->setTimezone($tz);
        $tradingDay = $dt->modify('-3 hours')->format('Y-m-d');
        $todayReset = $dt->setTime(3, 0, 0);
        $nextReset = ($dt >= $todayReset) ? $todayReset->modify('+1 day') : $todayReset;

        return [
            'trading_day' => $tradingDay,
            'next_reset_unix' => $nextReset->getTimestamp(),
            'server_now_unix' => $now,
        ];
    }

    private function sanitizeUrl(string $raw): string
    {
        $u = trim($raw);
        if ($u === '') {
            return '';
        }
        if (!preg_match('#^https?://#i', $u)) {
            $u = 'https://' . ltrim($u, '/');
        }
        if (!preg_match('#^https?://#i', $u)) {
            return '';
        }
        return substr($u, 0, 1000);
    }

    private function baseSymbol(string $sym): string
    {
        $u = strtoupper(trim($sym));
        if (strlen($u) > 4 && ($u[strlen($u) - 1] === 'M' || $u[strlen($u) - 1] === 'C')) {
            return substr($u, 0, -1);
        }
        return $u;
    }

    private function getManualWatchlist(): array
    {
        $deskSnap = $this->db->getManualDeskSnapshot();
        $raw = [];
        if (is_array($deskSnap['watchlist'] ?? null)) {
            $raw = $deskSnap['watchlist'];
        }
        if (empty($raw) && !empty($deskSnap['active_symbol'])) {
            $raw = [(string)$deskSnap['active_symbol']];
        }
        $out = [];
        $seen = [];
        foreach ($raw as $s) {
            $sym = trim((string)$s);
            if ($sym === '') {
                continue;
            }
            $key = strtoupper($sym);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $sym;
        }
        return $out;
    }

    private function loadRawMeta(): array
    {
        $dayInfo = $this->tradingDayInfo();
        $raw = (string)$this->db->getSetting(self::SETTING_KEY, '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $decoded = [];
        }

        $lastResetDay = (string)($decoded['last_reset_day'] ?? '');
        $needsReset = ($lastResetDay !== '' && $lastResetDay !== $dayInfo['trading_day']);
        $dirty = ($lastResetDay !== $dayInfo['trading_day']);

        $meta = [];
        if (is_array($decoded['meta_by_symbol'] ?? null)) {
            foreach ($decoded['meta_by_symbol'] as $k => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $uk = strtoupper(trim((string)$k));
                if ($uk === '') {
                    continue;
                }
                $meta[$uk] = $row;
            }
        }

        // Seamless migration from legacy `assets` list if present
        if (is_array($decoded['assets'] ?? null)) {
            foreach ($decoded['assets'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $uk = strtoupper(trim((string)($item['symbol'] ?? '')));
                if ($uk === '' || isset($meta[$uk])) {
                    continue;
                }
                $meta[$uk] = [
                    'tv_url' => (string)($item['tv_url'] ?? ''),
                    'bias' => (string)($item['bias'] ?? 'neutral'),
                    'daily_status' => (string)($item['daily_status'] ?? 'pending'),
                    'updated_today_at' => $item['updated_today_at'] ?? null,
                ];
                $dirty = true;
            }
        }

        // Normalize every stored symbol & apply 3:00 AM BDT daily status reset (Bias & TV URL preserved!)
        foreach ($meta as $uk => &$row) {
            $bias = strtolower(trim((string)($row['bias'] ?? 'neutral')));
            if (!in_array($bias, self::ALLOWED_BIAS, true)) {
                $bias = 'neutral';
            }
            $status = strtolower(trim((string)($row['daily_status'] ?? 'pending')));
            if (!in_array($status, self::ALLOWED_STATUS, true)) {
                $status = 'pending';
            }
            $updAt = isset($row['updated_today_at']) && is_numeric($row['updated_today_at'])
                ? (int)$row['updated_today_at']
                : null;
            if ($needsReset && ($status !== 'pending' || $updAt !== null)) {
                $status = 'pending';
                $updAt = null;
                $dirty = true;
            }
            $row = [
                'tv_url' => $this->sanitizeUrl((string)($row['tv_url'] ?? '')),
                'bias' => $bias,
                'daily_status' => $status,
                'updated_today_at' => $updAt,
            ];
        }
        unset($row);

        if ($dirty) {
            $this->saveRawMeta($dayInfo['trading_day'], $meta);
        }

        return [$dayInfo, $meta];
    }

    private function saveRawMeta(string $tradingDay, array $meta): void
    {
        $this->db->setSetting(self::SETTING_KEY, json_encode([
            'last_reset_day' => $tradingDay,
            'meta_by_symbol' => $meta,
        ]));
    }

    private function buildWorkspacePayload(): array
    {
        [$dayInfo, $meta] = $this->loadRawMeta();
        $watchlist = $this->getManualWatchlist();

        $assets = [];
        foreach ($watchlist as $sym) {
            $uk = strtoupper($sym);
            $base = $this->baseSymbol($sym);
            $m = $meta[$uk] ?? ($meta[$base] ?? null);
            $assets[] = [
                'id' => $uk,
                'symbol' => $sym,
                'tv_url' => is_array($m) ? (string)($m['tv_url'] ?? '') : '',
                'bias' => is_array($m) ? (string)($m['bias'] ?? 'neutral') : 'neutral',
                'daily_status' => is_array($m) ? (string)($m['daily_status'] ?? 'pending') : 'pending',
                'updated_today_at' => is_array($m) ? ($m['updated_today_at'] ?? null) : null,
            ];
        }

        return [
            'trading_day' => $dayInfo['trading_day'],
            'next_reset_unix' => $dayInfo['next_reset_unix'],
            'server_now_unix' => $dayInfo['server_now_unix'],
            'assets' => $assets,
        ];
    }

    public function getWorkspace(): void
    {
        json_response(true, $this->buildWorkspacePayload(), 'Manual daily workspace retrieved');
    }

    public function saveAsset(array $body): void
    {
        [$dayInfo, $meta] = $this->loadRawMeta();
        $rawSym = trim((string)($body['symbol'] ?? $body['id'] ?? ''));
        $uk = strtoupper($rawSym);
        if ($uk === '') {
            json_response(false, null, 'Asset symbol is required', 400);
        }

        $base = $this->baseSymbol($uk);
        $cur = $meta[$uk] ?? ($meta[$base] ?? [
            'tv_url' => '',
            'bias' => 'neutral',
            'daily_status' => 'pending',
            'updated_today_at' => null,
        ]);

        if (array_key_exists('tv_url', $body)) {
            $cur['tv_url'] = $this->sanitizeUrl((string)$body['tv_url']);
        }
        if (array_key_exists('bias', $body)) {
            $b = strtolower(trim((string)$body['bias']));
            if (in_array($b, self::ALLOWED_BIAS, true)) {
                $cur['bias'] = $b;
            }
        }

        $meta[$uk] = $cur;
        $this->saveRawMeta($dayInfo['trading_day'], $meta);

        $msg = $cur['tv_url'] !== '' ? "{$rawSym} TradingView link saved" : "{$rawSym} TradingView link cleared";
        json_response(true, $this->buildWorkspacePayload(), $msg);
    }

    public function updateStatus(array $body): void
    {
        [$dayInfo, $meta] = $this->loadRawMeta();
        $rawSym = trim((string)($body['symbol'] ?? $body['id'] ?? ''));
        $uk = strtoupper($rawSym);
        if ($uk === '') {
            json_response(false, null, 'Asset symbol is required', 400);
        }

        $hasBias = array_key_exists('bias', $body);
        $hasStatus = array_key_exists('daily_status', $body);
        if (!$hasBias && !$hasStatus) {
            json_response(false, null, 'Provide bias or daily_status to update', 400);
        }

        $base = $this->baseSymbol($uk);
        $cur = $meta[$uk] ?? ($meta[$base] ?? [
            'tv_url' => '',
            'bias' => 'neutral',
            'daily_status' => 'pending',
            'updated_today_at' => null,
        ]);

        $now = time();
        if ($hasBias) {
            $b = strtolower(trim((string)$body['bias']));
            if (!in_array($b, self::ALLOWED_BIAS, true)) {
                json_response(false, null, 'Invalid bias (expected up, down, neutral)', 400);
            }
            $cur['bias'] = $b;
        }
        if ($hasStatus) {
            $st = strtolower(trim((string)$body['daily_status']));
            if (!in_array($st, self::ALLOWED_STATUS, true)) {
                json_response(false, null, 'Invalid daily_status', 400);
            }
            $cur['daily_status'] = $st;
            $cur['updated_today_at'] = ($st === 'pending') ? null : $now;
        }

        $meta[$uk] = $cur;
        $this->saveRawMeta($dayInfo['trading_day'], $meta);
        json_response(true, $this->buildWorkspacePayload(), 'Status updated');
    }

    public function deleteAsset(array $body): void
    {
        // Assets are synced from Manual Trade Watchlist; clear TradingView link only if called
        [$dayInfo, $meta] = $this->loadRawMeta();
        $uk = strtoupper(trim((string)($body['symbol'] ?? $body['id'] ?? '')));
        if ($uk !== '' && isset($meta[$uk])) {
            $meta[$uk]['tv_url'] = '';
            $this->saveRawMeta($dayInfo['trading_day'], $meta);
        }
        json_response(true, $this->buildWorkspacePayload(), 'TradingView link cleared');
    }

    public function resetToday(): void
    {
        [$dayInfo, $meta] = $this->loadRawMeta();
        foreach ($meta as &$row) {
            $row['daily_status'] = 'pending';
            $row['updated_today_at'] = null;
        }
        unset($row);
        $this->saveRawMeta($dayInfo['trading_day'], $meta);
        json_response(true, $this->buildWorkspacePayload(), "Today's statuses reset (Bias & TV links preserved)");
    }
}
