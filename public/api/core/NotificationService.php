<?php
declare(strict_types=1);

class NotificationService
{
    private const LIST_KEY = 'universal_notifications_v1';
    private const STATE_KEY = 'universal_notif_diff_state_v1';
    private const MAX_ITEMS = 150;
    private const ALLOWED_CATS = ['manual', 'algo', 'invest', 'hedge', 'capital'];

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(?string $category = null, int $limit = 60): array
    {
        $items = $this->readList();
        $unreadTotal = 0;
        $catUnread = ['manual' => 0, 'algo' => 0, 'invest' => 0, 'hedge' => 0, 'capital' => 0];
        foreach ($items as $it) {
            if (empty($it['is_read'])) {
                $unreadTotal++;
                $c = (string)($it['category'] ?? 'capital');
                if (isset($catUnread[$c])) {
                    $catUnread[$c]++;
                }
            }
        }

        $cat = strtolower(trim((string)($category ?? 'all')));
        $filtered = ($cat !== '' && $cat !== 'all' && in_array($cat, self::ALLOWED_CATS, true))
            ? array_values(array_filter($items, static fn(array $x): bool => ($x['category'] ?? '') === $cat))
            : $items;

        $lim = max(1, min(self::MAX_ITEMS, $limit));
        return [
            'notifications' => array_slice($filtered, 0, $lim),
            'unread_count' => $unreadTotal,
            'category_unread' => $catUnread,
            'total_count' => count($items),
        ];
    }

    public function markRead(?int $id = null, bool $all = false, ?string $category = null): array
    {
        $items = $this->readList();
        $cat = strtolower(trim((string)($category ?? 'all')));
        $changed = false;
        foreach ($items as &$it) {
            if ($all) {
                if ($cat === '' || $cat === 'all' || ($it['category'] ?? '') === $cat) {
                    if (empty($it['is_read'])) {
                        $it['is_read'] = true;
                        $changed = true;
                    }
                }
            } elseif ($id !== null && (int)($it['id'] ?? 0) === $id) {
                if (empty($it['is_read'])) {
                    $it['is_read'] = true;
                    $changed = true;
                }
            }
        }
        unset($it);
        if ($changed) {
            $this->writeList($items);
        }
        return $this->listAll($category);
    }

    public function clear(?string $category = null): array
    {
        $cat = strtolower(trim((string)($category ?? 'all')));
        if ($cat === '' || $cat === 'all') {
            $this->writeList([]);
        } else {
            $items = array_values(array_filter(
                $this->readList(),
                static fn(array $x): bool => ($x['category'] ?? '') !== $cat
            ));
            $this->writeList($items);
        }
        return $this->listAll($category);
    }

    public function push(string $category, string $severity, string $title, string $message, string $tab = 'capital-allocation', ?string $dedupeKey = null): void
    {
        $cat = in_array($category, self::ALLOWED_CATS, true) ? $category : 'capital';
        $items = $this->readList();
        $now = time();
        if ($dedupeKey !== null && $dedupeKey !== '') {
            foreach (array_slice($items, 0, 25) as $existing) {
                if (($existing['dedupe_key'] ?? '') === $dedupeKey && ($now - (int)($existing['created_at_unix'] ?? 0)) < 120) {
                    return;
                }
            }
        }
        $nextId = 1;
        if (!empty($items)) {
            $nextId = (int)($items[0]['id'] ?? 0) + 1;
        }
        array_unshift($items, [
            'id' => $nextId,
            'category' => $cat,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'tab' => $tab,
            'dedupe_key' => $dedupeKey,
            'is_read' => false,
            'created_at_unix' => $now,
        ]);
        if (count($items) > self::MAX_ITEMS) {
            $items = array_slice($items, 0, self::MAX_ITEMS);
        }
        $this->writeList($items);
    }

    /**
     * Safely diffs incoming VPS sync payload against previous snapshot state
     * and records notifications ONLY on real state transitions across all 5 workspaces.
     */
    public function ingestVpsSync(array $body): void
    {
        $rawPrev = (string)$this->db->getSetting(self::STATE_KEY, '');
        $prev = $rawPrev !== '' ? json_decode($rawPrev, true) : null;
        $isFirstSeed = !is_array($prev) || empty($prev['_seeded']);
        if (!is_array($prev)) {
            $prev = [];
        }

        $next = ['_seeded' => true];
        $toAdd = [];

        // 1) MANUAL & TRIGGER RADAR
        $mLive = is_array($body['manual_desk_live'] ?? null) ? $body['manual_desk_live'] : null;
        $mSum = is_array($mLive['desk_summary'] ?? null) ? $mLive['desk_summary'] : null;
        if ($mSum !== null) {
            $prevTrig = is_array($prev['triggers'] ?? null) ? $prev['triggers'] : [];
            $curTrig = [];
            $allT = array_merge(
                is_array($mSum['active_mss_triggers'] ?? null) ? $mSum['active_mss_triggers'] : [],
                is_array($mSum['recent_mss_triggers'] ?? null) ? array_slice($mSum['recent_mss_triggers'], 0, 20) : []
            );
            foreach ($allT as $t) {
                $tid = (string)($t['id'] ?? '');
                if ($tid === '') continue;
                $st = strtoupper((string)($t['status'] ?? ''));
                $curTrig[$tid] = $st;
                $oldSt = $prevTrig[$tid] ?? null;
                if (!$isFirstSeed && $oldSt !== $st) {
                    $sym = (string)($t['symbol'] ?? '');
                    $dir = strtoupper((string)($t['direction'] ?? ''));
                    $mode = strtoupper((string)($t['trigger_mode'] ?? 'POI_MSS'));
                    $sev = in_array($st, ['FILLED'], true) ? 'success'
                        : (in_array($st, ['INVALIDATED', 'FAILED', 'DEAD_ZONE'], true) ? 'warn' : 'info');
                    $lvl = ($st === 'WAIT_FIBO' && !empty($t['fibo_50'])) ? $t['fibo_50'] : ($t['poi_price'] ?? '');
                    $title = "Radar #{$tid} {$sym} {$dir} → {$st}";
                    $msg = $oldSt
                        ? "{$mode} changed {$oldSt} → {$st}" . ($lvl !== '' ? " @ {$lvl}" : '')
                        : "{$mode} {$st}" . ($lvl !== '' ? " @ {$lvl}" : '');
                    if (!empty($t['note'])) {
                        $msg .= ' · ' . (string)$t['note'];
                    }
                    $toAdd[] = ['manual', $sev, $title, $msg, 'trigger-radar', "trig:{$tid}:{$st}"];
                }
            }
            $next['triggers'] = $curTrig;

            // Manual open positions diff
            $prevMPos = is_array($prev['manual_pos'] ?? null) ? $prev['manual_pos'] : [];
            $curMPos = [];
            foreach (is_array($mSum['open_positions'] ?? null) ? $mSum['open_positions'] : [] as $p) {
                $tk = (string)($p['ticket'] ?? '');
                if ($tk === '') continue;
                $curMPos[$tk] = [
                    'symbol' => (string)($p['symbol'] ?? ''),
                    'direction' => strtoupper((string)($p['direction'] ?? '')),
                    'lot' => (string)($p['lot'] ?? ''),
                    'entry' => (string)($p['entry_price'] ?? ''),
                ];
                if (!$isFirstSeed && !isset($prevMPos[$tk])) {
                    $toAdd[] = [
                        'manual',
                        'success',
                        "Manual {$curMPos[$tk]['direction']} Opened: {$curMPos[$tk]['symbol']}",
                        "Ticket #{$tk} · {$curMPos[$tk]['lot']}L @ {$curMPos[$tk]['entry']}",
                        'manual-trade',
                        "mpos:open:{$tk}",
                    ];
                }
            }
            if (!$isFirstSeed) {
                foreach ($prevMPos as $oldTk => $oldInfo) {
                    if (!isset($curMPos[$oldTk])) {
                        $toAdd[] = [
                            'manual',
                            'info',
                            "Manual Position Closed: {$oldInfo['symbol']}",
                            "Ticket #{$oldTk} ({$oldInfo['direction']} {$oldInfo['lot']}L) closed",
                            'manual-analytics',
                            "mpos:close:{$oldTk}",
                        ];
                    }
                }
            }
            $next['manual_pos'] = $curMPos;
        } else {
            $next['triggers'] = $prev['triggers'] ?? [];
            $next['manual_pos'] = $prev['manual_pos'] ?? [];
        }

        // 2) ALGO CLIENTS
        $algoLive = is_array($body['algo_clients_live'] ?? null)
            ? $body['algo_clients_live']
            : (is_array($body['algo_clients'] ?? null) ? $body['algo_clients'] : null);
        if ($algoLive !== null) {
            $prevAlgo = is_array($prev['algo'] ?? null) ? $prev['algo'] : [];
            $curAlgo = [];
            foreach ($algoLive as $cid => $item) {
                if (!is_array($item)) continue;
                $idKey = (string)($item['client_id'] ?? $item['id'] ?? $cid);
                $st = strtoupper((string)($item['status'] ?? ''));
                $lt = is_array($item['live_tracking'] ?? null) ? $item['live_tracking'] : [];
                $em = is_array($lt['entry_mod'] ?? null) ? $lt['entry_mod'] : [];
                $emSt = strtoupper((string)($em['status'] ?? 'IDLE'));
                $openCnt = (int)($item['open_trades_count'] ?? 0);
                $name = (string)($item['name'] ?? $item['symbol'] ?? "Algo #{$idKey}");
                $curAlgo[$idKey] = ['status' => $st, 'em' => $emSt, 'open' => $openCnt, 'name' => $name];
                $old = $prevAlgo[$idKey] ?? null;
                if (!$isFirstSeed && is_array($old)) {
                    if ($old['status'] !== $st && $st !== '') {
                        $sev = str_contains($st, 'TARGET') ? 'success' : (str_contains($st, 'FLOOR') || str_contains($st, 'HALT') ? 'error' : 'info');
                        $toAdd[] = ['algo', $sev, "Algo {$name} → {$st}", "Status changed {$old['status']} → {$st}", 'algo-clients', "algo:st:{$idKey}:{$st}"];
                    }
                    if ($old['em'] !== $emSt && in_array($emSt, ['TOUCHED', 'WAIT_FIBO'], true)) {
                        $emDir = strtoupper((string)($em['direction'] ?? ''));
                        $toAdd[] = ['algo', 'info', "Algo {$name}: {$emSt} ({$emDir})", "Entry module transitioned {$old['em']} → {$emSt}", 'algo-clients', "algo:em:{$idKey}:{$emSt}"];
                    }
                    if ($openCnt > (int)$old['open']) {
                        $toAdd[] = ['algo', 'success', "Algo Trade Opened: {$name}", "Active open trades: {$openCnt}", 'algo-clients', "algo:open:{$idKey}:{$openCnt}"];
                    } elseif ($openCnt < (int)$old['open']) {
                        $toAdd[] = ['algo', 'info', "Algo Trade Closed: {$name}", "Remaining open trades: {$openCnt}", 'algo-clients', "algo:close:{$idKey}:{$openCnt}"];
                    }
                }
            }
            $next['algo'] = $curAlgo;
        } else {
            $next['algo'] = $prev['algo'] ?? [];
        }

        // 3) INVESTMENT DESK
        $invLive = is_array($body['investment_live'] ?? null) ? $body['investment_live'] : null;
        if ($invLive !== null) {
            $prevInvPos = is_array($prev['inv_pos'] ?? null) ? $prev['inv_pos'] : [];
            $curInvPos = [];
            foreach (is_array($invLive['positions'] ?? null) ? $invLive['positions'] : [] as $p) {
                $tk = (string)($p['ticket'] ?? '');
                if ($tk === '') continue;
                $sym = (string)($p['symbol'] ?? '');
                $curInvPos[$tk] = $sym;
                if (!$isFirstSeed && !isset($prevInvPos[$tk])) {
                    $toAdd[] = ['invest', 'success', "Investment Opened: {$sym}", "Position #{$tk} added to portfolio", 'investment-home', "inv:open:{$tk}"];
                }
            }
            if (!$isFirstSeed) {
                foreach ($prevInvPos as $oldTk => $oldSym) {
                    if (!isset($curInvPos[$oldTk])) {
                        $toAdd[] = ['invest', 'info', "Investment Closed: {$oldSym}", "Position #{$oldTk} closed", 'investment-history', "inv:close:{$oldTk}"];
                    }
                }
            }
            $next['inv_pos'] = $curInvPos;

            // Investment watcher alerts
            $prevInvAlerts = is_array($prev['inv_alerts'] ?? null) ? $prev['inv_alerts'] : [];
            $curInvAlerts = [];
            foreach (is_array($invLive['alerts'] ?? null) ? array_slice($invLive['alerts'], 0, 15) : [] as $al) {
                $ak = md5(json_encode([$al['type'] ?? '', $al['symbol'] ?? '', $al['message'] ?? '']));
                $curInvAlerts[$ak] = true;
                if (!$isFirstSeed && !isset($prevInvAlerts[$ak])) {
                    $aType = (string)($al['type'] ?? 'PORTFOLIO_ALERT');
                    $aMsg = (string)($al['message'] ?? 'Investment portfolio alert');
                    $toAdd[] = ['invest', 'warn', "Invest Alert: {$aType}", $aMsg, 'investment-home', "inv:al:{$ak}"];
                }
            }
            $next['inv_alerts'] = $curInvAlerts;
        } else {
            $next['inv_pos'] = $prev['inv_pos'] ?? [];
            $next['inv_alerts'] = $prev['inv_alerts'] ?? [];
        }

        // 4) HEDGE DESK
        $hdgLive = is_array($body['hedge_live'] ?? null) ? $body['hedge_live'] : null;
        if ($hdgLive !== null) {
            $prevHdg = is_array($prev['hdg_pos'] ?? null) ? $prev['hdg_pos'] : [];
            $curHdg = [];
            foreach (is_array($hdgLive['positions'] ?? null) ? $hdgLive['positions'] : [] as $p) {
                $tk = (string)($p['ticket'] ?? '');
                if ($tk === '') continue;
                $sym = (string)($p['symbol'] ?? '');
                $curHdg[$tk] = $sym;
                if (!$isFirstSeed && !isset($prevHdg[$tk])) {
                    $toAdd[] = ['hedge', 'warn', "Hedge Opened: {$sym}", "Hedge position #{$tk} activated", 'hedge-home', "hdg:open:{$tk}"];
                }
            }
            if (!$isFirstSeed) {
                foreach ($prevHdg as $oldTk => $oldSym) {
                    if (!isset($curHdg[$oldTk])) {
                        $toAdd[] = ['hedge', 'info', "Hedge Closed: {$oldSym}", "Hedge position #{$oldTk} closed", 'hedge-home', "hdg:close:{$oldTk}"];
                    }
                }
            }
            $next['hdg_pos'] = $curHdg;
        } else {
            $next['hdg_pos'] = $prev['hdg_pos'] ?? [];
        }

        // 5) CAPITAL, DRAWDOWN GUARDS & MT5 CONNECTION
        $dd = is_array($body['drawdown_guards'] ?? null) ? $body['drawdown_guards'] : null;
        if ($dd !== null) {
            $prevDd = is_array($prev['dd'] ?? null) ? $prev['dd'] : [];
            $curDd = [
                'd80' => !empty($dd['daily_80_blocked']),
                'd90' => !empty($dd['daily_90_hedged']),
                'uni' => !empty($dd['universal_triggered']),
            ];
            if (!$isFirstSeed) {
                if ($curDd['d80'] && empty($prevDd['d80'])) {
                    $toAdd[] = ['capital', 'warn', 'Daily 80% Risk Gate Triggered', 'New Algo & Manual entries blocked for today', 'drawdown-control', 'dd:80:on'];
                }
                if ($curDd['d90'] && empty($prevDd['d90'])) {
                    $toAdd[] = ['capital', 'error', 'Daily 90% Auto-Hedge Triggered', 'Investment positions auto-hedged to protect equity', 'drawdown-control', 'dd:90:on'];
                }
                if ($curDd['uni'] && empty($prevDd['uni'])) {
                    $toAdd[] = ['capital', 'error', 'Universal Drawdown Gate Triggered', 'Zero-balance failover activated', 'drawdown-control', 'dd:uni:on'];
                }
            }
            $next['dd'] = $curDd;
        } else {
            $next['dd'] = $prev['dd'] ?? [];
        }

        $mc = is_array($body['mt5_connection'] ?? null) ? $body['mt5_connection'] : null;
        if ($mc !== null) {
            $connected = !empty($mc['connected']);
            $prevConn = array_key_exists('mt5_conn', $prev) ? (bool)$prev['mt5_conn'] : null;
            if (!$isFirstSeed && $prevConn !== null && $prevConn !== $connected) {
                $toAdd[] = [
                    'capital',
                    $connected ? 'success' : 'error',
                    $connected ? 'MT5 Terminal Connected' : 'MT5 Terminal Disconnected',
                    $connected ? 'Live broker feed restored' : 'Broker feed lost — check VPS terminal',
                    'noc',
                    'mt5:' . ($connected ? 'on' : 'off'),
                ];
            }
            $next['mt5_conn'] = $connected;
        } elseif (array_key_exists('mt5_conn', $prev)) {
            $next['mt5_conn'] = $prev['mt5_conn'];
        }

        $this->db->setSetting(self::STATE_KEY, json_encode($next, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        foreach ($toAdd as $n) {
            $this->push($n[0], $n[1], $n[2], $n[3], $n[4], $n[5]);
        }
    }

    private function readList(): array
    {
        $raw = (string)$this->db->getSetting(self::LIST_KEY, '');
        if ($raw === '') return [];
        $arr = json_decode($raw, true);
        return is_array($arr) ? $arr : [];
    }

    private function writeList(array $items): void
    {
        $this->db->setSetting(self::LIST_KEY, json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
