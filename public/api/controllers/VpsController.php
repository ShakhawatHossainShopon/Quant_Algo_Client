<?php
declare(strict_types=1);

class VpsController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function normalizeStateCode(string $rawCode, string $rawStatus): string
    {
        $c = strtoupper(trim($rawCode ?: $rawStatus));
        if ($c === 'ONLINE' || $c === 'ACTIVE') return 'ACTIVE';
        if ($c === 'TRYING_ACTIVE') return 'TRYING_ACTIVE';
        if ($c === 'NIGHT_SLEEP') return 'NIGHT_SLEEP';
        if ($c === 'POWER_CUT_SLEEP' || $c === 'POWER_OUTAGE') return 'POWER_CUT_SLEEP';
        if ($c === 'LOW_BATTERY_SHUTDOWN') return 'OFFLINE_GAP';
        return 'ACTIVE';
    }

    private function computeSchedule(string $mode, int $nowUnix): array
    {
        $mode = normalize_vps_mode($mode);
        if ($mode === 'FULL_24_7') {
            return [
                'mode' => 'FULL_24_7',
                'start_hour_bdt' => 10,
                'end_hour_bdt' => 22,
                'in_active_window' => true,
                'seconds_until_sleep' => null,
                'seconds_until_wake' => null,
            ];
        }

        // Fixed Bangladesh Time (UTC+6) boundaries for 10:00 AM - 10:00 PM BDT
        $bdtTs = $nowUnix + 21600;
        $y = (int)gmdate('Y', $bdtTs);
        $m = (int)gmdate('n', $bdtTs);
        $d = (int)gmdate('j', $bdtTs);
        $h = (int)gmdate('G', $bdtTs);

        $today10Unix = gmmktime(10, 0, 0, $m, $d, $y) - 21600;
        $today22Unix = gmmktime(22, 0, 0, $m, $d, $y) - 21600;
        $tomorrow10Unix = $today10Unix + 86400;

        if ($h >= 10 && $h < 22) {
            return [
                'mode' => 'SCHEDULED_10_22',
                'start_hour_bdt' => 10,
                'end_hour_bdt' => 22,
                'in_active_window' => true,
                'seconds_until_sleep' => max(0, $today22Unix - $nowUnix),
                'seconds_until_wake' => null,
            ];
        }

        $nextWakeUnix = ($h >= 22) ? $tomorrow10Unix : $today10Unix;
        return [
            'mode' => 'SCHEDULED_10_22',
            'start_hour_bdt' => 10,
            'end_hour_bdt' => 22,
            'in_active_window' => false,
            'seconds_until_sleep' => null,
            'seconds_until_wake' => max(0, $nextWakeUnix - $nowUnix),
        ];
    }

    public function sync(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }

        $now = time();
        $current = $this->db->getSnapshot();
        $prevHb = (int)($current['last_heartbeat'] ?? 0);
        $prevStatus = strtoupper((string)($current['vps_status'] ?? 'OFFLINE'));

        // Auto-record downtime gap & credit completed NIGHT_SLEEP energy (0.8W) when returning after >60s
        if ($prevHb > 0 && ($now - $prevHb) > 60) {
            $gapSec = $now - $prevHb;
            $reason = ($prevStatus === 'NIGHT_SLEEP') ? 'NIGHT_SLEEP'
                : (($prevStatus === 'POWER_CUT_SLEEP') ? 'POWER_CUT_SLEEP'
                : (($prevStatus === 'LOW_BATTERY_SHUTDOWN') ? 'LOW_BATTERY_SHUTDOWN' : 'OFFLINE_GAP'));
            $this->db->recordDowntime(gmdate('c', $prevHb), gmdate('c', $now), $gapSec, $reason);

            if ($prevStatus === 'NIGHT_SLEEP') {
                $this->db->recordEnergySample($now, $gapSec, NIGHT_SLEEP_WATTS, true);
            }
        }

        $pending = $this->db->getPendingCommands();
        $hasPendingMode = false;
        foreach ($pending as $c) {
            if ($c['action'] === 'SET_MODE') {
                $hasPendingMode = true;
                break;
            }
        }

        $incomingMode = normalize_vps_mode((string)($body['vps_mode'] ?? ($current['vps_mode'] ?? 'SCHEDULED_12_20')));
        $effectiveMode = $hasPendingMode ? normalize_vps_mode((string)($current['vps_mode'] ?? $incomingMode)) : $incomingMode;

        $vpsStatus = (string)($body['vps_status'] ?? 'ONLINE');
        $stateCode = $this->normalizeStateCode((string)($body['state_code'] ?? ''), $vpsStatus);
        $stateReason = trim((string)($body['state_reason'] ?? ''));
        $lidState = strtoupper((string)($body['lid_state'] ?? ($body['power']['lid_state'] ?? ($current['lid_state'] ?? 'UNKNOWN'))));

        $mt5Conn = $body['mt5_connection'] ?? null;
        $acc = (!empty($body['account']) && is_array($body['account'])) ? $body['account'] : null;
        if (!$mt5Conn && $acc) {
            $mt5Conn = [
                'connected' => (bool)($acc['connected'] ?? false),
                'login_masked' => $acc['login_masked'] ?? null,
                'server' => $acc['server'] ?? null,
                'account_category' => $acc['account_category'] ?? null,
                'is_cent' => isset($acc['is_cent']) ? (bool)$acc['is_cent'] : null,
                'account_unit' => $acc['account_unit'] ?? null,
                'symbol_suffix' => $acc['symbol_suffix'] ?? null,
                'currency' => $acc['currency'] ?? null,
                'balance' => isset($acc['balance']) ? (float)$acc['balance'] : null,
                'balance_usd' => isset($acc['balance_usd']) ? (float)$acc['balance_usd'] : null,
            ];
        } elseif (is_array($mt5Conn) && $acc) {
            // Backfill balance/currency fields from account payload if older sender omitted them
            if (!array_key_exists('currency', $mt5Conn) || $mt5Conn['currency'] === null) {
                $mt5Conn['currency'] = $acc['currency'] ?? null;
            }
            if (!array_key_exists('balance', $mt5Conn) || $mt5Conn['balance'] === null) {
                $mt5Conn['balance'] = isset($acc['balance']) ? (float)$acc['balance'] : null;
            }
            if (!array_key_exists('balance_usd', $mt5Conn) || $mt5Conn['balance_usd'] === null) {
                $mt5Conn['balance_usd'] = isset($acc['balance_usd']) ? (float)$acc['balance_usd'] : null;
            }
        }

        // Enforce strict readiness on server side too
        $mt5ProcOk = isset($body['system_health']['mt5_process_running']) ? (bool)$body['system_health']['mt5_process_running'] : true;
        $mt5BrokerOk = is_array($mt5Conn) ? (bool)($mt5Conn['connected'] ?? false) : false;
        $mt5ErrStr = array_key_exists('mt5_error', $body) && $body['mt5_error'] !== null ? (string)$body['mt5_error'] : null;
        if ($stateCode === 'ACTIVE' && (!$mt5ProcOk || !$mt5BrokerOk || !empty($mt5ErrStr))) {
            $stateCode = 'TRYING_ACTIVE';
            $vpsStatus = 'TRYING_ACTIVE';
            if (!$mt5ProcOk) {
                $stateReason = 'MT5 Terminal Starting / Not Running';
            } elseif (!$mt5BrokerOk) {
                $stateReason = 'MT5 Broker Disconnected / Reconnecting';
            } else {
                $stateReason = 'MT5 Sync Issue: ' . substr((string)$mt5ErrStr, 0, 80);
            }
        }
        if ($stateReason === '') {
            $stateReason = ($stateCode === 'ACTIVE') ? 'All Systems Connected (Wi-Fi + MT5 + Broker)' : $stateCode;
        }

        $update = [
            'vps_status' => $vpsStatus,
            'state_code' => $stateCode,
            'state_reason' => $stateReason,
            'vps_mode' => $effectiveMode,
            'lid_state' => $lidState,
            'last_heartbeat' => $now,
            'next_wake_iso' => array_key_exists('next_wake_iso', $body) ? ($body['next_wake_iso'] ?: null) : null,
            'power_json' => isset($body['power']) ? json_encode($body['power']) : ($current['power_json'] ?? null),
            'system_health_json' => isset($body['system_health']) ? json_encode($body['system_health']) : ($current['system_health_json'] ?? null),
            'mt5_connection_json' => $mt5Conn ? json_encode($mt5Conn) : ($current['mt5_connection_json'] ?? null),
            'account_json' => array_key_exists('account', $body) ? ($body['account'] ? json_encode($body['account']) : null) : ($current['account_json'] ?? null),
            'positions_json' => isset($body['positions']) ? json_encode($body['positions']) : ($current['positions_json'] ?? '[]'),
            'mt5_error' => $mt5ErrStr,
        ];
        if (isset($body['symbols']) && is_array($body['symbols'])) {
            $update['symbols_json'] = json_encode($body['symbols']);
        }

        $this->db->upsertSnapshot($update);

        if (isset($body['core_vps']) && is_array($body['core_vps'])) {
            $this->db->setSetting('core_vps_json', json_encode($body['core_vps']));
        }
        if (isset($body['trading_engine_details']) && is_array($body['trading_engine_details'])) {
            $this->db->setSetting('trading_engine_details_json', json_encode($body['trading_engine_details']));
        }

        // Record state interval + automatic monthly rollover
        $cpu = isset($body['system_health']['cpu_percent']) ? (float)$body['system_health']['cpu_percent']
            : (isset($body['power']['cpu_percent']) ? (float)$body['power']['cpu_percent'] : null);
        $ram = isset($body['system_health']['ram_percent']) ? (float)$body['system_health']['ram_percent']
            : (isset($body['power']['ram_percent']) ? (float)$body['power']['ram_percent'] : null);
        $this->db->recordStateHeartbeat($now, $stateCode, $cpu, $ram, $stateReason);

        // Credit daily energy rollup (dt capped at 60s per active sync)
        $incomingWatts = isset($body['power']['estimated_watts']) ? (float)$body['power']['estimated_watts'] : null;
        if ($incomingWatts !== null && $incomingWatts >= 0) {
            $dtSec = ($prevHb > 0) ? min(60, max(1, $now - $prevHb)) : 3;
            $isNight = ($stateCode === 'NIGHT_SLEEP');
            $this->db->recordEnergySample($now, $dtSec, $isNight ? NIGHT_SLEEP_WATTS : $incomingWatts, $isNight);
        }

        if (!empty($body['downtime_logs']) && is_array($body['downtime_logs'])) {
            $existingLogs = $this->db->getDowntimeLogs(10);
            if (empty($existingLogs)) {
                $this->db->syncDowntimeLogs($body['downtime_logs']);
            }
        }

        if (!empty($body['risk_models']) && is_array($body['risk_models'])) {
            $this->db->upsertRiskModels($body['risk_models']);
        }
        if (!empty($body['strategies']) && is_array($body['strategies'])) {
            $this->db->upsertRegistryModels('strategies', $body['strategies']);
            $this->db->pruneRegistryModels('strategies', $body['strategies']);
        }
        if (!empty($body['market_analysis_models']) && is_array($body['market_analysis_models'])) {
            $this->db->upsertRegistryModels('market_analysis_models', $body['market_analysis_models']);
            $this->db->pruneRegistryModels('market_analysis_models', $body['market_analysis_models']);
        }
        if (!empty($body['daily_drawdown_models']) && is_array($body['daily_drawdown_models'])) {
            $this->db->upsertRegistryModels('daily_drawdown_models', $body['daily_drawdown_models']);
        }
        if (!empty($body['position_sizers']) && is_array($body['position_sizers'])) {
            $this->db->upsertRegistryModels('position_sizers', $body['position_sizers']);
        }
        if (!empty($body['mt5_symbols']) && is_array($body['mt5_symbols'])) {
            $this->db->upsertMt5Symbols($body['mt5_symbols']);
        }
        if (!empty($body['mt5_account_mode']) && is_string($body['mt5_account_mode'])) {
            $this->db->setSetting('mt5_account_mode', strtoupper(trim($body['mt5_account_mode'])));
        }
        if (isset($body['algo_clients_live']) && is_array($body['algo_clients_live'])) {
            $this->db->syncAlgoClientsTelemetry($body['algo_clients_live']);
        }
        if (isset($body['manual_desk_live']) && is_array($body['manual_desk_live'])) {
            $this->db->saveManualDeskSnapshot($body['manual_desk_live']);
        }
        if (isset($body['investment_live']) && is_array($body['investment_live'])) {
            $this->db->saveInvestmentSnapshot($body['investment_live']);
        }
        if (isset($body['hedge_live']) && is_array($body['hedge_live'])) {
            $this->db->saveHedgeSnapshot($body['hedge_live']);
        }
        if (isset($body['backend_logs']) && is_array($body['backend_logs'])) {
            $bl = $body['backend_logs'];
            $entries = isset($bl['entries']) && is_array($bl['entries']) ? array_slice($bl['entries'], -120) : [];
            $compactLogs = [
                'entries' => $entries,
                'error_count_15m' => (int)($bl['error_count_15m'] ?? 0),
                'error_count_total' => (int)($bl['error_count_total'] ?? 0),
                'warning_count_total' => (int)($bl['warning_count_total'] ?? 0),
                'last_error' => isset($bl['last_error']) && is_array($bl['last_error']) ? $bl['last_error'] : null,
                'updated_at' => (string)($bl['updated_at'] ?? gmdate('c', $now)),
            ];
            $this->db->setSetting('backend_logs_json', json_encode($compactLogs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $pendingBacktestJobs = $this->db->claimPendingBacktestJobs(3);
        $pendingAlgoCommands = $this->db->getPendingAlgoCommands(10);
        $pendingManualCommands = $this->db->getPendingManualCommands(15);
        $pendingInvestmentCommands = $this->db->getPendingInvestmentCommands(15);
        $pendingHedgeCommands = $this->db->getPendingHedgeCommands(15);

        try {
            require_once __DIR__ . '/../core/NotificationService.php';
            (new NotificationService($this->db))->ingestVpsSync($body);
        } catch (\Throwable $e) {
            // Never impact VPS sync loop
        }

        json_response(true, [
            'storage_engine' => $this->db->getEngine(),
            'php_version' => PHP_VERSION,
            'server_time_unix' => $now,
            'vps_mode' => $effectiveMode,
            'pending_commands' => $pending,
            'pending_backtest_jobs' => $pendingBacktestJobs,
            'pending_algo_commands' => $pendingAlgoCommands,
            'pending_manual_commands' => $pendingManualCommands,
            'pending_investment_commands' => $pendingInvestmentCommands,
            'pending_hedge_commands' => $pendingHedgeCommands,
            'department_budgets' => $this->db->getDepartmentBudgets(),
            'drawdown_control_config' => (function () {
                $cfg = $this->db->getDrawdownControlConfig();
                if ((float)($cfg['universal_anchor_usd'] ?? 0.0) <= 0.0) {
                    $bl = $this->db->getAccountBaseline();
                    if (!empty($bl['balance_usd']) && (float)$bl['balance_usd'] > 0.0) {
                        $cfg['universal_anchor_usd'] = (float)$bl['balance_usd'];
                    }
                }
                return $cfg;
            })(),
        ], 'Snapshot synced');
    }

    public function commandResult(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }

        $cmdId = (int)($body['command_id'] ?? 0);
        if ($cmdId <= 0) {
            json_response(false, null, 'command_id is required', 400);
        }

        $status = strtoupper((string)($body['status'] ?? 'COMPLETED'));
        $result = $body['result'] ?? null;
        $message = (string)($body['message'] ?? '');

        $updated = $this->db->completeCommand($cmdId, $status, $result, $message);
        json_response(true, ['command_id' => $cmdId, 'updated' => $updated], 'Command result recorded');
    }

    private function aggregateWindow(array $intervals, int $winStart, int $winEnd): array
    {
        $totals = [
            'active_sec' => 0,
            'trying_active_sec' => 0,
            'night_sleep_sec' => 0,
            'power_cut_sleep_sec' => 0,
            'offline_gap_sec' => 0,
            'gap_sec' => 0,
            'power_cut_count' => 0,
        ];
        foreach ($intervals as $iv) {
            $s = (int)$iv['start_unix'];
            $e = (int)$iv['end_unix'];
            $overlap = min($e, $winEnd) - max($s, $winStart);
            if ($overlap <= 0) {
                continue;
            }
            $type = (string)$iv['state_type'];
            if ($type === 'ACTIVE') {
                $totals['active_sec'] += $overlap;
            } elseif ($type === 'TRYING_ACTIVE') {
                $totals['trying_active_sec'] += $overlap;
            } elseif ($type === 'NIGHT_SLEEP') {
                $totals['night_sleep_sec'] += $overlap;
            } elseif ($type === 'POWER_CUT_SLEEP') {
                $totals['power_cut_sleep_sec'] += $overlap;
                $totals['power_cut_count'] += 1;
            } else {
                $totals['offline_gap_sec'] += $overlap;
            }
        }
        $totals['gap_sec'] = $totals['power_cut_sleep_sec'] + $totals['offline_gap_sec'];
        return $totals;
    }

    public function status(): void
    {
        $now = time();
        $this->db->ensureMonthlyRollover($now);
        $snap = $this->db->getSnapshot();
        $lastHb = (int)($snap['last_heartbeat'] ?? 0);
        $offlineSec = $lastHb > 0 ? max(0, $now - $lastHb) : null;
        $rawStatus = strtoupper((string)($snap['vps_status'] ?? 'OFFLINE'));
        $stateCode = strtoupper((string)($snap['state_code'] ?? 'ACTIVE'));
        $mode = normalize_vps_mode((string)($snap['vps_mode'] ?? 'SCHEDULED_12_20'));
        $lidState = strtoupper((string)($snap['lid_state'] ?? 'UNKNOWN'));

        $power = !empty($snap['power_json']) ? json_decode($snap['power_json'], true) : null;
        $systemHealth = !empty($snap['system_health_json']) ? json_decode($snap['system_health_json'], true) : null;
        $mt5Connection = !empty($snap['mt5_connection_json']) ? json_decode($snap['mt5_connection_json'], true) : null;
        $snapAcc = !empty($snap['account_json']) ? json_decode($snap['account_json'], true) : null;
        if (!$mt5Connection && is_array($snapAcc)) {
            $mt5Connection = [
                'connected' => (bool)($snapAcc['connected'] ?? false),
                'login_masked' => $snapAcc['login_masked'] ?? null,
                'server' => $snapAcc['server'] ?? null,
                'account_category' => $snapAcc['account_category'] ?? null,
                'is_cent' => isset($snapAcc['is_cent']) ? (bool)$snapAcc['is_cent'] : null,
                'account_unit' => $snapAcc['account_unit'] ?? null,
                'symbol_suffix' => $snapAcc['symbol_suffix'] ?? null,
                'currency' => $snapAcc['currency'] ?? null,
                'balance' => isset($snapAcc['balance']) ? (float)$snapAcc['balance'] : null,
                'balance_usd' => isset($snapAcc['balance_usd']) ? (float)$snapAcc['balance_usd'] : null,
            ];
        } elseif (is_array($mt5Connection) && is_array($snapAcc)) {
            if (!isset($mt5Connection['currency'])) $mt5Connection['currency'] = $snapAcc['currency'] ?? null;
            if (!isset($mt5Connection['balance'])) $mt5Connection['balance'] = isset($snapAcc['balance']) ? (float)$snapAcc['balance'] : null;
            if (!isset($mt5Connection['balance_usd'])) $mt5Connection['balance_usd'] = isset($snapAcc['balance_usd']) ? (float)$snapAcc['balance_usd'] : null;
        }

        $storedReason = trim((string)($snap['state_reason'] ?? ''));
        $mt5ProcRunning = isset($systemHealth['mt5_process_running']) ? (bool)$systemHealth['mt5_process_running'] : false;
        $mt5BrokerConnected = is_array($mt5Connection) ? (bool)($mt5Connection['connected'] ?? false) : false;
        $mt5Err = !empty($snap['mt5_error']) ? (string)$snap['mt5_error'] : null;

        if ($lastHb === 0) {
            $computedState = 'NEVER_CONNECTED';
            $statusBadge = 'Waiting for first VPS heartbeat';
            $statusReason = 'Laptop Sentinel has not synced yet';
        } elseif ($rawStatus === 'LOW_BATTERY_SHUTDOWN') {
            $computedState = 'ACTION_REQUIRED';
            $statusBadge = 'Manual Power-On Needed';
            $statusReason = 'Critical Low Battery Shutdown (<=15% on DC)';
        } elseif (($rawStatus === 'NIGHT_SLEEP' || $stateCode === 'NIGHT_SLEEP') && $offlineSec > OFFLINE_THRESHOLD_SECONDS) {
            $computedState = 'NIGHT_SLEEP';
            $statusBadge = 'Night Sleep Mode — Next Wake 10:00 AM BDT';
            $statusReason = 'Scheduled Night Sleep (10:00 PM – 10:00 AM BDT)';
        } elseif (($rawStatus === 'POWER_CUT_SLEEP' || $stateCode === 'POWER_CUT_SLEEP') && $offlineSec > OFFLINE_THRESHOLD_SECONDS && $offlineSec <= ACTION_REQUIRED_OFFLINE_SECONDS) {
            $computedState = 'POWER_CUT_SLEEP';
            $statusBadge = 'Power-Cut Sleep (5m RTC Auto-Wake Loop)';
            $statusReason = 'AC Power Cut — Sleeping on Battery to Conserve Charge';
        } elseif ($offlineSec > ACTION_REQUIRED_OFFLINE_SECONDS) {
            $computedState = 'ACTION_REQUIRED';
            $statusBadge = 'Manual Power-On Required';
            $statusReason = 'Unexpectedly Offline > 6 Hours (Possible Power Loss or Wi-Fi Down)';
        } elseif ($offlineSec > OFFLINE_THRESHOLD_SECONDS) {
            $computedState = 'OFFLINE';
            $statusBadge = 'Inactive / Offline';
            $statusReason = 'No Heartbeat — Wi-Fi / Internet Drop, Restart, or Power Loss';
        } elseif (!$mt5ProcRunning || !$mt5BrokerConnected || $mt5Err !== null || $stateCode === 'TRYING_ACTIVE') {
            $computedState = 'TRYING_ACTIVE';
            $statusBadge = 'Trying to Activate';
            if ($storedReason !== '' && $stateCode === 'TRYING_ACTIVE') {
                $statusReason = $storedReason;
            } elseif (!$mt5ProcRunning) {
                $statusReason = 'MT5 Terminal Starting / Not Running';
            } elseif (!$mt5BrokerConnected) {
                $statusReason = 'MT5 Broker Disconnected / Reconnecting';
            } else {
                $statusReason = 'MT5 Sync Issue: ' . substr((string)$mt5Err, 0, 80);
            }
        } else {
            $computedState = 'ONLINE';
            $statusBadge = 'Active · All Systems Ready';
            $statusReason = 'Wi-Fi + MT5 Terminal + Broker Connected';
        }

        // Pure Time Analytics (ZERO percentages!)
        $curMonthKey = Database::bdtMonthKey($now);
        $intervals = $this->db->getCurrentMonthIntervals($curMonthKey);

        if ($lastHb > 0 && $offlineSec > OFFLINE_THRESHOLD_SECONDS) {
            $liveGapType = ($computedState === 'NIGHT_SLEEP') ? 'NIGHT_SLEEP'
                : (($computedState === 'POWER_CUT_SLEEP') ? 'POWER_CUT_SLEEP' : 'OFFLINE_GAP');
            $intervals[] = [
                'id' => 0,
                'month_key' => $curMonthKey,
                'state_type' => $liveGapType,
                'start_unix' => $lastHb,
                'end_unix' => $now,
                'duration_sec' => $offlineSec,
                'reason' => $liveGapType,
            ];
        }

        $todayStart = Database::bdtTodayStartUnix($now);
        $weekStart = $now - (7 * 86400);

        $todayAgg = $this->aggregateWindow($intervals, $todayStart, $now);
        $weekAgg = $this->aggregateWindow($intervals, $weekStart, $now);
        $monthAgg = $this->aggregateWindow($intervals, 0, $now);

        $continuousUptimeSec = 0;
        if ($computedState === 'ONLINE') {
            $sentinelCont = isset($systemHealth['continuous_vps_uptime_sec']) ? (int)$systemHealth['continuous_vps_uptime_sec'] : 0;
            $intervalCont = 0;
            if (!empty($intervals)) {
                $lastIv = end($intervals);
                if (($lastIv['state_type'] ?? '') === 'ACTIVE') {
                    $intervalCont = max(0, (int)$lastIv['duration_sec']);
                }
            }
            $continuousUptimeSec = max($sentinelCont, $intervalCont);
        }

        $recentEvents = array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'month_key' => $r['month_key'],
                'state_type' => $r['state_type'],
                'start_unix' => (int)$r['start_unix'],
                'end_unix' => (int)$r['end_unix'],
                'duration_sec' => (int)$r['duration_sec'],
                'reason' => $r['reason'],
            ];
        }, $this->db->getRecentStateEvents($curMonthKey, 15));

        $archives = $this->db->getMonthlyArchives();

        // Live Energy & Cost Summary (BDT)
        $energySummary = $this->db->getEnergySummary($now);
        $liveWatts = ($computedState === 'NIGHT_SLEEP') ? NIGHT_SLEEP_WATTS
            : (($computedState === 'POWER_CUT_SLEEP' || $computedState === 'OFFLINE' || $computedState === 'ACTION_REQUIRED') ? 0.0
            : (isset($power['estimated_watts']) ? round((float)$power['estimated_watts'], 1) : 0.0));
        $powerSource = (string)($power['power_source'] ?? 'Load-Calibrated');

        // Accurate 30-day projection from actual active runtime (e.g. ৳18 in 4d 20h -> ৳18 / 116h * 720h = ৳111.72 for 24/7)
        $rateBdt = (float)($energySummary['kwh_rate_bdt'] ?? 0.0);
        $monthKwhReal = (float)($energySummary['this_month']['kwh'] ?? 0.0);
        $activeHoursReal = ((int)($monthAgg['active_sec'] ?? 0)) / 3600.0;
        $isScheduledMode = in_array($mode, ['SCHEDULED_10_22', 'SCHEDULED_12_21', 'SCHEDULED_12_20', 'SCHEDULED_11_20'], true);
        $targetActiveHrs30 = $isScheduledMode ? 360.0 : 720.0; // 12h/day vs 24h/day over 30 days
        $targetSleepHrs30 = $isScheduledMode ? 360.0 : 0.0;

        $avgActiveWatts = 0.0;
        if ($activeHoursReal >= 0.25 && $monthKwhReal > 0.0) {
            $avgActiveWatts = ($monthKwhReal * 1000.0) / $activeHoursReal;
        } elseif ((float)($energySummary['avg_watts_30d'] ?? 0.0) > 0.0) {
            $avgActiveWatts = (float)$energySummary['avg_watts_30d'];
        } elseif ($liveWatts > 0.0) {
            $avgActiveWatts = $liveWatts;
        }

        $pred30Kwh = $avgActiveWatts > 0.0
            ? round((($avgActiveWatts * $targetActiveHrs30) + (NIGHT_SLEEP_WATTS * $targetSleepHrs30)) / 1000.0, 2)
            : 0.0;
        $pred30CostBdt = round($pred30Kwh * $rateBdt, 2);

        $energyPayload = [
            'live_watts' => $liveWatts,
            'power_source' => $powerSource,
            'kwh_rate_bdt' => $rateBdt,
            'today' => $energySummary['today'],
            'this_week' => $energySummary['this_week'],
            'this_month' => $energySummary['this_month'],
            'prediction_30d' => [
                'kwh' => $pred30Kwh,
                'cost_bdt' => $pred30CostBdt,
                'avg_watts' => round($avgActiveWatts, 1),
                'daily_avg_kwh' => round($pred30Kwh / 30.0, 3),
                'mode_label' => $isScheduledMode ? '12h/d' : '24/7',
                'active_hours_basis' => round($activeHoursReal, 1),
            ],
        ];

        $schedulePayload = $this->computeSchedule($mode, $now);

        $rawLogsJson = $this->db->getSetting('backend_logs_json', '');
        $decodedLogs = $rawLogsJson ? json_decode($rawLogsJson, true) : null;
        $consoleSummary = [
            'error_count_15m' => is_array($decodedLogs) ? (int)($decodedLogs['error_count_15m'] ?? 0) : 0,
            'error_count_total' => is_array($decodedLogs) ? (int)($decodedLogs['error_count_total'] ?? 0) : 0,
            'warning_count_total' => is_array($decodedLogs) ? (int)($decodedLogs['warning_count_total'] ?? 0) : 0,
            'updated_at' => is_array($decodedLogs) ? ($decodedLogs['updated_at'] ?? null) : null,
        ];

        $rawCoreVpsJson = $this->db->getSetting('core_vps_json', '');
        $coreVps = $rawCoreVpsJson ? json_decode($rawCoreVpsJson, true) : null;
        $rawTradingDetailsJson = $this->db->getSetting('trading_engine_details_json', '');
        $tradingEngineDetails = $rawTradingDetailsJson ? json_decode($rawTradingDetailsJson, true) : null;
        $savedSchedRaw = $this->db->getSetting('vps_schedule_json', '');
        $savedSched = $savedSchedRaw ? json_decode($savedSchedRaw, true) : null;
        $vpsSchedule = (is_array($coreVps) && is_array($coreVps['schedule'] ?? null))
            ? $coreVps['schedule']
            : (is_array($savedSched) ? $savedSched : [
                'start_min' => 600,
                'end_min' => 1320,
                'start_label' => '10:00 AM',
                'end_label' => '10:00 PM',
                'window_label' => '10:00 AM–10:00 PM',
            ]);

        json_response(true, [
            'storage_engine' => $this->db->getEngine(),
            'php_version' => PHP_VERSION,
            'sqlite_size_bytes' => $this->db->getSqliteSizeBytes(),
            'computed_state' => $computedState,
            'status_badge' => $statusBadge,
            'status_reason' => $statusReason,
            'state_code' => $stateCode,
            'raw_vps_status' => $rawStatus,
            'vps_mode' => $mode,
            'next_wake_iso' => $snap['next_wake_iso'] ?? null,
            'lid_state' => $lidState,
            'last_heartbeat_unix' => $lastHb,
            'last_heartbeat_iso' => $lastHb > 0 ? gmdate('c', $lastHb) : null,
            'server_time_unix' => $now,
            'offline_seconds' => $offlineSec,
            'offline_threshold_seconds' => OFFLINE_THRESHOLD_SECONDS,
            'action_required' => ($computedState === 'ACTION_REQUIRED'),
            'continuous_uptime_sec' => $continuousUptimeSec,
            'schedule' => $schedulePayload,
            'vps_schedule' => $vpsSchedule,
            'energy' => $energyPayload,
            'power' => $power,
            'system_health' => $systemHealth,
            'core_vps' => is_array($coreVps) ? $coreVps : null,
            'trading_engine_details' => is_array($tradingEngineDetails) ? $tradingEngineDetails : null,
            'gaps_and_uptime' => [
                'today' => [
                    'active_sec' => $todayAgg['active_sec'],
                    'trying_active_sec' => $todayAgg['trying_active_sec'],
                    'night_sleep_sec' => $todayAgg['night_sleep_sec'],
                    'power_cut_sleep_sec' => $todayAgg['power_cut_sleep_sec'],
                    'offline_gap_sec' => $todayAgg['offline_gap_sec'],
                    'gap_sec' => $todayAgg['gap_sec'],
                ],
                'this_week' => [
                    'active_sec' => $weekAgg['active_sec'],
                    'trying_active_sec' => $weekAgg['trying_active_sec'],
                    'night_sleep_sec' => $weekAgg['night_sleep_sec'],
                    'power_cut_sleep_sec' => $weekAgg['power_cut_sleep_sec'],
                    'offline_gap_sec' => $weekAgg['offline_gap_sec'],
                    'gap_sec' => $weekAgg['gap_sec'],
                ],
                'this_month' => [
                    'month_key' => $curMonthKey,
                    'active_sec' => $monthAgg['active_sec'],
                    'trying_active_sec' => $monthAgg['trying_active_sec'],
                    'night_sleep_sec' => $monthAgg['night_sleep_sec'],
                    'power_cut_sleep_sec' => $monthAgg['power_cut_sleep_sec'],
                    'offline_gap_sec' => $monthAgg['offline_gap_sec'],
                    'gap_sec' => $monthAgg['gap_sec'],
                    'power_cut_count' => $monthAgg['power_cut_count'],
                ],
            ],
            'recent_state_events' => $recentEvents,
            'monthly_archives' => $archives,
            'mt5_connection' => $mt5Connection,
            'mt5_error' => $snap['mt5_error'] ?? null,
            'console_summary' => $consoleSummary,
            'monthly_cycle' => $this->computeMonthlyCycle($now),
        ], 'VPS NOC status retrieved');
    }

    private function computeMonthlyCycle(int $nowUnix): array
    {
        $bdtTs = $nowUnix + 21600;
        $y = (int)gmdate('Y', $bdtTs);
        $m = (int)gmdate('n', $bdtTs);
        $d = (int)gmdate('j', $bdtTs);
        $daysInMonth = (int)gmdate('t', $bdtTs);
        $monthStartUnix = gmmktime(0, 0, 0, $m, 1, $y) - 21600;
        $nextM = $m === 12 ? 1 : $m + 1;
        $nextY = $m === 12 ? $y + 1 : $y;
        $nextResetUnix = gmmktime(0, 0, 0, $nextM, 1, $nextY) - 21600;
        $totalSec = max(1, $nextResetUnix - $monthStartUnix);
        $elapsedSec = max(0, min($totalSec, $nowUnix - $monthStartUnix));
        $remSec = max(0, $nextResetUnix - $nowUnix);
        return [
            'month_key' => sprintf('%04d-%02d', $y, $m),
            'month_label' => gmdate('F Y', $bdtTs),
            'day_of_month' => $d,
            'days_in_month' => $daysInMonth,
            'month_start_unix' => $monthStartUnix,
            'next_reset_unix' => $nextResetUnix,
            'next_reset_label' => gmdate('01 M Y', $nextResetUnix + 21600) . ' · 12:00 AM BDT',
            'seconds_until_reset' => $remSec,
            'progress_pct' => round(($elapsedSec / $totalSec) * 100.0, 1),
        ];
    }

    public function logs(): void
    {
        $raw = $this->db->getSetting('backend_logs_json', '');
        $decoded = $raw ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $decoded = [
                'entries' => [],
                'error_count_15m' => 0,
                'error_count_total' => 0,
                'warning_count_total' => 0,
                'last_error' => null,
                'updated_at' => null,
            ];
        }
        json_response(true, $decoded, 'Backend console logs retrieved');
    }

    public function setMode(array $body): void
    {
        $raw = strtoupper(trim((string)($body['mode'] ?? '')));
        if (!in_array($raw, ['SCHEDULED_10_22', 'SCHEDULED_12_21', 'SCHEDULED_12_20', 'SCHEDULED_11_20', 'FULL_24_7'], true)) {
            json_response(false, null, 'Invalid mode. Use SCHEDULED_10_22 or FULL_24_7', 400);
        }
        $mode = normalize_vps_mode($raw);

        $this->db->setVpsMode($mode);
        $cmd = $this->db->enqueueCommand('SET_MODE', ['mode' => $mode]);
        json_response(true, ['vps_mode' => $mode, 'command' => $cmd], "Mode switched to {$mode}");
    }

    private function parseScheduleTimeToMin(string $raw): ?int
    {
        $s = strtoupper(trim($raw));
        if (preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)$/', $s, $m)) {
            $hh = (int)$m[1];
            $mm = (int)$m[2];
            $ap = $m[3];
            if ($hh < 1 || $hh > 12 || $mm < 0 || $mm > 59) return null;
            if ($ap === 'AM') $hh = ($hh === 12) ? 0 : $hh;
            else $hh = ($hh === 12) ? 12 : ($hh + 12);
            return $hh * 60 + $mm;
        }
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $s, $m)) {
            $hh = (int)$m[1];
            $mm = (int)$m[2];
            if ($hh < 0 || $hh > 23 || $mm < 0 || $mm > 59) return null;
            return $hh * 60 + $mm;
        }
        return null;
    }

    private function formatMinToAmPm(int $mins): string
    {
        $m = (($mins % 1440) + 1440) % 1440;
        $h24 = intdiv($m, 60);
        $mm = $m % 60;
        $ap = $h24 < 12 ? 'AM' : 'PM';
        $h12 = $h24 % 12;
        if ($h12 === 0) $h12 = 12;
        return sprintf('%d:%02d %s', $h12, $mm, $ap);
    }

    public function setSchedule(array $body): void
    {
        $startRaw = trim((string)($body['start_time'] ?? ''));
        $endRaw = trim((string)($body['end_time'] ?? ''));
        $sMin = $this->parseScheduleTimeToMin($startRaw);
        $eMin = $this->parseScheduleTimeToMin($endRaw);
        if ($sMin === null || $eMin === null) {
            json_response(false, null, 'Invalid time format. Use HH:MM or HH:MM AM/PM', 400);
        }
        if ($sMin === $eMin) {
            json_response(false, null, 'Start time and End time cannot be identical. Use 24/7 Full VPS mode instead.', 400);
        }
        $switchSched = array_key_exists('switch_to_scheduled', $body) ? !empty($body['switch_to_scheduled']) : true;
        $sLbl = $this->formatMinToAmPm($sMin);
        $eLbl = $this->formatMinToAmPm($eMin);
        $winLbl = "{$sLbl}–{$eLbl}";
        $sched = [
            'start_min' => $sMin,
            'end_min' => $eMin,
            'start_label' => $sLbl,
            'end_label' => $eLbl,
            'window_label' => $winLbl,
        ];
        $this->db->setSetting('vps_schedule_json', json_encode($sched, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if ($switchSched) {
            $this->db->setVpsMode('SCHEDULED_10_22');
        }
        $cmd = $this->db->enqueueCommand('SET_SCHEDULE', [
            'start_time' => $sLbl,
            'end_time' => $eLbl,
            'switch_to_scheduled' => $switchSched,
        ]);
        json_response(true, ['vps_schedule' => $sched, 'command' => $cmd], "Schedule queued: {$winLbl} BDT");
    }

    public function setTariff(array $body): void
    {
        $rate = isset($body['kwh_rate_bdt']) ? (float)$body['kwh_rate_bdt'] : 0.0;
        if ($rate <= 0 || $rate > 500) {
            json_response(false, null, 'kwh_rate_bdt must be between 0.01 and 500', 400);
        }
        $saved = $this->db->setKwhRateBdt($rate);
        json_response(true, ['kwh_rate_bdt' => $saved], "Electricity tariff updated to ৳{$saved}/Unit");
    }

    public function getCommand(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid command id required', 400);
        }
        $cmd = $this->db->getCommandById($id);
        if (!$cmd) {
            json_response(false, null, 'Command not found or already pruned', 404);
        }
        json_response(true, $cmd, 'Command retrieved');
    }

    public function resetHistory(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            require_admin($this->db, $body);
        }
        $includeBacktests = !empty($body['include_backtests']);
        $res = $this->db->resetVpsHistory($includeBacktests);
        json_response(true, $res, 'VPS history, uptime, energy, downtime & console logs reset cleanly (backup saved)');
    }
}
