<?php
declare(strict_types=1);

class VpsController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function sync(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }

        $now = time();
        $current = $this->db->getSnapshot();
        $prevHb = (int)($current['last_heartbeat'] ?? 0);
        $prevStatus = (string)($current['vps_status'] ?? 'OFFLINE');

        // Auto-record downtime gap when VPS comes back online after > 60s gap
        if ($prevHb > 0 && ($now - $prevHb) > 60) {
            $reason = ($prevStatus === 'NIGHT_SLEEP') ? 'NIGHT_SLEEP' : (($prevStatus === 'LOW_BATTERY_SHUTDOWN') ? 'LOW_BATTERY_SHUTDOWN' : 'OFFLINE_GAP');
            $this->db->recordDowntime(gmdate('c', $prevHb), gmdate('c', $now), $now - $prevHb, $reason);
        }

        // Preserve remote mode if a SET_MODE command is pending; otherwise keep synced mode
        $pending = $this->db->getPendingCommands();
        $hasPendingMode = false;
        foreach ($pending as $c) {
            if ($c['action'] === 'SET_MODE') {
                $hasPendingMode = true;
                break;
            }
        }

        $incomingMode = (string)($body['vps_mode'] ?? ($current['vps_mode'] ?? 'SCHEDULED_11_20'));
        if (!in_array($incomingMode, VALID_VPS_MODES, true)) {
            $incomingMode = 'SCHEDULED_11_20';
        }
        $effectiveMode = $hasPendingMode ? (string)($current['vps_mode'] ?? $incomingMode) : $incomingMode;

        $update = [
            'vps_status' => (string)($body['vps_status'] ?? 'ONLINE'),
            'vps_mode' => $effectiveMode,
            'last_heartbeat' => $now,
            'power_json' => isset($body['power']) ? json_encode($body['power']) : ($current['power_json'] ?? null),
            'account_json' => array_key_exists('account', $body) ? ($body['account'] ? json_encode($body['account']) : null) : ($current['account_json'] ?? null),
            'positions_json' => isset($body['positions']) ? json_encode($body['positions']) : ($current['positions_json'] ?? '[]'),
            'mt5_error' => array_key_exists('mt5_error', $body) ? ($body['mt5_error'] !== null ? (string)$body['mt5_error'] : null) : null,
        ];
        if (isset($body['symbols']) && is_array($body['symbols'])) {
            $update['symbols_json'] = json_encode($body['symbols']);
        }

        $this->db->upsertSnapshot($update);

        if (!empty($body['downtime_logs']) && is_array($body['downtime_logs'])) {
            $existingLogs = $this->db->getDowntimeLogs(10);
            if (empty($existingLogs)) {
                $this->db->syncDowntimeLogs($body['downtime_logs']);
            }
        }

        json_response(true, [
            'storage_engine' => $this->db->getEngine(),
            'php_version' => PHP_VERSION,
            'server_time_unix' => $now,
            'vps_mode' => $effectiveMode,
            'pending_commands' => $pending,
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

    public function status(): void
    {
        $snap = $this->db->getSnapshot();
        $now = time();
        $lastHb = (int)($snap['last_heartbeat'] ?? 0);
        $offlineSec = $lastHb > 0 ? max(0, $now - $lastHb) : null;
        $rawStatus = strtoupper((string)($snap['vps_status'] ?? 'OFFLINE'));
        $mode = (string)($snap['vps_mode'] ?? 'SCHEDULED_11_20');

        if ($lastHb === 0) {
            $computedState = 'NEVER_CONNECTED';
            $statusBadge = '⚪ Waiting for first VPS heartbeat';
        } elseif ($rawStatus === 'LOW_BATTERY_SHUTDOWN') {
            $computedState = 'ACTION_REQUIRED';
            $statusBadge = '🚨 ACTION REQUIRED: Manual Power-On Needed (Low Battery Shutdown)';
        } elseif ($rawStatus === 'NIGHT_SLEEP' && $offlineSec > OFFLINE_THRESHOLD_SECONDS) {
            $computedState = 'NIGHT_SLEEP';
            $statusBadge = '🌙 Night Sleep Mode (Next Auto-Wake: 11:00 AM BDT)';
        } elseif ($offlineSec > ACTION_REQUIRED_OFFLINE_SECONDS) {
            $computedState = 'ACTION_REQUIRED';
            $statusBadge = '🚨 ACTION REQUIRED: Manual Power-On Needed';
        } elseif ($offlineSec > OFFLINE_THRESHOLD_SECONDS) {
            $computedState = 'OFFLINE';
            $statusBadge = '🔴 Inactive / Offline';
        } else {
            $computedState = 'ONLINE';
            $statusBadge = '🟢 Online';
        }

        $power = !empty($snap['power_json']) ? json_decode($snap['power_json'], true) : null;
        $account = !empty($snap['account_json']) ? json_decode($snap['account_json'], true) : null;
        $positions = !empty($snap['positions_json']) ? json_decode($snap['positions_json'], true) : [];
        $downtime = $this->db->getDowntimeLogs(10);

        json_response(true, [
            'storage_engine' => $this->db->getEngine(),
            'php_version' => PHP_VERSION,
            'computed_state' => $computedState,
            'status_badge' => $statusBadge,
            'raw_vps_status' => $rawStatus,
            'vps_mode' => $mode,
            'last_heartbeat_unix' => $lastHb,
            'last_heartbeat_iso' => $lastHb > 0 ? gmdate('c', $lastHb) : null,
            'server_time_unix' => $now,
            'offline_seconds' => $offlineSec,
            'offline_threshold_seconds' => OFFLINE_THRESHOLD_SECONDS,
            'action_required' => ($computedState === 'ACTION_REQUIRED'),
            'power' => $power,
            'account' => $account,
            'positions_count' => is_array($positions) ? count($positions) : 0,
            'mt5_error' => $snap['mt5_error'] ?? null,
            'last_downtime' => $downtime[0] ?? null,
            'downtime_logs' => $downtime,
        ], 'VPS status retrieved');
    }

    public function setMode(array $body): void
    {
        $mode = strtoupper(trim((string)($body['mode'] ?? '')));
        if (!in_array($mode, VALID_VPS_MODES, true)) {
            json_response(false, null, 'Invalid mode. Use SCHEDULED_11_20 or FULL_24_7', 400);
        }

        $this->db->setVpsMode($mode);
        $cmd = $this->db->enqueueCommand('SET_MODE', ['mode' => $mode]);
        json_response(true, ['vps_mode' => $mode, 'command' => $cmd], "Mode switched to {$mode}");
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
}
