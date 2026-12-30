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

    private function loadState(): array
    {
        $dayInfo = $this->tradingDayInfo();
        $raw = (string)$this->db->getSetting(self::SETTING_KEY, '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $decoded = [];
        }

        $lastResetDay = (string)($decoded['last_reset_day'] ?? '');
        $rawAssets = is_array($decoded['assets'] ?? null) ? $decoded['assets'] : [];
        $needsReset = ($lastResetDay !== '' && $lastResetDay !== $dayInfo['trading_day']);
        $dirty = false;

        $assets = [];
        foreach ($rawAssets as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = trim((string)($item['id'] ?? ''));
            $sym = strtoupper(trim((string)($item['symbol'] ?? '')));
            if ($id === '' || $sym === '') {
                continue;
            }
            $bias = strtolower(trim((string)($item['bias'] ?? 'neutral')));
            if (!in_array($bias, self::ALLOWED_BIAS, true)) {
                $bias = 'neutral';
            }
            $status = strtolower(trim((string)($item['daily_status'] ?? 'pending')));
            if (!in_array($status, self::ALLOWED_STATUS, true)) {
                $status = 'pending';
            }
            $updatedTodayAt = isset($item['updated_today_at']) && is_numeric($item['updated_today_at'])
                ? (int)$item['updated_today_at']
                : null;

            if ($needsReset) {
                if ($status !== 'pending' || $updatedTodayAt !== null) {
                    $status = 'pending';
                    $updatedTodayAt = null;
                    $dirty = true;
                }
            }

            $assets[] = [
                'id' => $id,
                'symbol' => substr($sym, 0, 32),
                'tv_url' => $this->sanitizeUrl((string)($item['tv_url'] ?? '')),
                'bias' => $bias,
                'daily_status' => $status,
                'updated_today_at' => $updatedTodayAt,
                'created_at' => isset($item['created_at']) && is_numeric($item['created_at']) ? (int)$item['created_at'] : $dayInfo['server_now_unix'],
            ];
        }

        if ($lastResetDay !== $dayInfo['trading_day']) {
            $dirty = true;
        }

        $state = [
            'last_reset_day' => $dayInfo['trading_day'],
            'assets' => $assets,
        ];
        if ($dirty) {
            $this->saveState($state);
        }

        return [
            'trading_day' => $dayInfo['trading_day'],
            'next_reset_unix' => $dayInfo['next_reset_unix'],
            'server_now_unix' => $dayInfo['server_now_unix'],
            'assets' => $assets,
        ];
    }

    private function saveState(array $state): void
    {
        $this->db->setSetting(self::SETTING_KEY, json_encode([
            'last_reset_day' => (string)($state['last_reset_day'] ?? $this->tradingDayInfo()['trading_day']),
            'assets' => array_values($state['assets'] ?? []),
        ]));
    }

    public function getWorkspace(): void
    {
        json_response(true, $this->loadState(), 'Manual daily workspace retrieved');
    }

    public function saveAsset(array $body): void
    {
        $state = $this->loadState();
        $assets = $state['assets'];

        $id = trim((string)($body['id'] ?? ''));
        $symbol = strtoupper(trim((string)($body['symbol'] ?? '')));
        if ($symbol === '') {
            json_response(false, null, 'Asset symbol is required', 400);
        }
        $symbol = substr(preg_replace('/[^A-Z0-9._\-\/ ]+/', '', $symbol) ?: $symbol, 0, 32);
        $tvUrl = $this->sanitizeUrl((string)($body['tv_url'] ?? ''));
        $bias = strtolower(trim((string)($body['bias'] ?? 'neutral')));
        if (!in_array($bias, self::ALLOWED_BIAS, true)) {
            $bias = 'neutral';
        }

        $now = time();
        $updated = false;
        if ($id !== '') {
            foreach ($assets as &$a) {
                if ($a['id'] === $id) {
                    $a['symbol'] = $symbol;
                    $a['tv_url'] = $tvUrl;
                    $a['bias'] = $bias;
                    $updated = true;
                    break;
                }
            }
            unset($a);
        }

        if (!$updated) {
            foreach ($assets as $a) {
                if (strtoupper($a['symbol']) === $symbol) {
                    json_response(false, null, "Asset {$symbol} already exists in Daily Workspace", 409);
                }
            }
            $newId = 'mw_' . bin2hex(random_bytes(6));
            $assets[] = [
                'id' => $newId,
                'symbol' => $symbol,
                'tv_url' => $tvUrl,
                'bias' => $bias,
                'daily_status' => 'pending',
                'updated_today_at' => null,
                'created_at' => $now,
            ];
        }

        $this->saveState([
            'last_reset_day' => $state['trading_day'],
            'assets' => $assets,
        ]);

        json_response(true, $this->loadState(), $updated ? "{$symbol} updated" : "{$symbol} added to Daily Workspace");
    }

    public function updateStatus(array $body): void
    {
        $state = $this->loadState();
        $assets = $state['assets'];
        $id = trim((string)($body['id'] ?? ''));
        if ($id === '') {
            json_response(false, null, 'Asset id is required', 400);
        }

        $hasBias = array_key_exists('bias', $body);
        $hasStatus = array_key_exists('daily_status', $body);
        if (!$hasBias && !$hasStatus) {
            json_response(false, null, 'Provide bias or daily_status to update', 400);
        }

        $found = false;
        $now = time();
        foreach ($assets as &$a) {
            if ($a['id'] === $id) {
                if ($hasBias) {
                    $b = strtolower(trim((string)$body['bias']));
                    if (!in_array($b, self::ALLOWED_BIAS, true)) {
                        json_response(false, null, 'Invalid bias (expected up, down, neutral)', 400);
                    }
                    $a['bias'] = $b;
                }
                if ($hasStatus) {
                    $st = strtolower(trim((string)$body['daily_status']));
                    if (!in_array($st, self::ALLOWED_STATUS, true)) {
                        json_response(false, null, 'Invalid daily_status', 400);
                    }
                    $a['daily_status'] = $st;
                    $a['updated_today_at'] = ($st === 'pending') ? null : $now;
                }
                $found = true;
                break;
            }
        }
        unset($a);

        if (!$found) {
            json_response(false, null, 'Asset not found', 404);
        }

        $this->saveState([
            'last_reset_day' => $state['trading_day'],
            'assets' => $assets,
        ]);

        json_response(true, $this->loadState(), 'Status updated');
    }

    public function deleteAsset(array $body): void
    {
        $state = $this->loadState();
        $id = trim((string)($body['id'] ?? ''));
        if ($id === '') {
            json_response(false, null, 'Asset id is required', 400);
        }
        $assets = array_values(array_filter($state['assets'], static fn($a) => $a['id'] !== $id));
        $this->saveState([
            'last_reset_day' => $state['trading_day'],
            'assets' => $assets,
        ]);
        json_response(true, $this->loadState(), 'Asset removed');
    }

    public function resetToday(): void
    {
        $state = $this->loadState();
        $assets = $state['assets'];
        foreach ($assets as &$a) {
            $a['daily_status'] = 'pending';
            $a['updated_today_at'] = null;
        }
        unset($a);
        $this->saveState([
            'last_reset_day' => $state['trading_day'],
            'assets' => $assets,
        ]);
        json_response(true, $this->loadState(), "Today's statuses reset (Bias preserved)");
    }
}
