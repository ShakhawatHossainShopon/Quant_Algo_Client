<?php
declare(strict_types=1);

class ManualTradeController
{
    private Database $db;

    private const ALLOWED_ACTIONS = [
        'CONFIGURE_DESK',
        'ADD_SYMBOL',
        'REMOVE_SYMBOL',
        'SET_ACTIVE',
        'PLACE_ORDER',
        'MODIFY_SL_TP',
        'MOVE_BREAKEVEN',
        'TRAIL_CANDLE',
        'TRAIL_TP',
        'UNDO_TRAIL',
        'CLOSE_POSITION',
        'CANCEL_ORDER',
        'ARM_MSS_TRIGGER',
        'UPDATE_MSS_TRIGGER',
        'CANCEL_MSS_TRIGGER',
        'FETCH_TRADE_SNAPSHOT',
    ];

    private const ALLOWED_ORDER_TYPES = [
        'BUY',
        'SELL',
        'BUY_LIMIT',
        'SELL_LIMIT',
        'BUY_STOP',
        'SELL_STOP',
    ];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function getLiveBalanceUsd(): ?float
    {
        $snap = $this->db->getSnapshot();
        $mc = !empty($snap['mt5_connection_json']) ? json_decode((string)$snap['mt5_connection_json'], true) : null;
        if (is_array($mc) && isset($mc['balance_usd']) && is_numeric($mc['balance_usd'])) {
            return round((float)$mc['balance_usd'], 2);
        }
        $acc = !empty($snap['account_json']) ? json_decode((string)$snap['account_json'], true) : null;
        if (is_array($acc) && isset($acc['balance_usd']) && is_numeric($acc['balance_usd'])) {
            return round((float)$acc['balance_usd'], 2);
        }
        return null;
    }

    private function computeActiveAlgoValuation(): float
    {
        $clients = $this->db->listAlgoClients();
        $sum = 0.0;
        foreach ($clients as $c) {
            if (strtoupper((string)($c['status'] ?? '')) === 'STOPPED') {
                continue;
            }
            $tel = is_array($c['telemetry'] ?? null) ? $c['telemetry'] : [];
            if (isset($tel['cycle_balance']) && is_numeric($tel['cycle_balance'])) {
                $sum += max(0.0, (float)$tel['cycle_balance']);
            } elseif (isset($tel['current_balance']) && is_numeric($tel['current_balance'])) {
                $sum += max(0.0, (float)$tel['current_balance']);
            } else {
                $sum += max(0.0, (float)($c['allocated_capital'] ?? 0.0));
            }
        }
        return round($sum, 2);
    }

    public function snapshot(): void
    {
        $vpsSnap = $this->db->getSnapshot();
        $lastHb = (int)($vpsSnap['last_heartbeat'] ?? 0);
        $now = time();
        $rawStatus = strtoupper((string)($vpsSnap['vps_status'] ?? 'OFFLINE'));
        $vpsStatus = ($lastHb > 0 && ($now - $lastHb) <= OFFLINE_THRESHOLD_SECONDS) ? $rawStatus : 'OFFLINE';

        $deskSnap = $this->db->getManualDeskSnapshot();
        $budgets = $this->db->getDepartmentBudgets();
        $liveBal = $this->getLiveBalanceUsd();
        $poolSummary = $liveBal !== null ? $this->db->computeAppFreePoolSummary((float)$liveBal) : null;

        json_response(true, [
            'snapshot' => $deskSnap,
            'vps_status' => $vpsStatus,
            'last_heartbeat' => $lastHb,
            'last_heartbeat_iso' => $lastHb > 0 ? gmdate('c', $lastHb) : null,
            'mt5_account_mode' => $this->db->getSetting('mt5_account_mode', 'UNKNOWN'),
            'mt5_symbols' => $this->db->listMt5Symbols(150),
            'risk_models' => $this->db->listRiskModels(),
            'daily_drawdown_models' => $this->db->listRegistryModels('daily_drawdown_models'),
            'position_sizers' => $this->db->listRegistryModels('position_sizers'),
            'recent_commands' => $this->db->listRecentManualCommands(15),
            'live_balance_usd' => $liveBal,
            'app_capital_usd' => $poolSummary ? $poolSummary['app_capital_usd'] : null,
            'unbudgeted_free_pool' => $poolSummary ? $poolSummary['unbudgeted_free_pool'] : null,
            'active_algo_valuation' => $this->computeActiveAlgoValuation(),
            'manual_budget' => round((float)($budgets['manual'] ?? 0.0), 2),
        ], 'Manual trade desk snapshot retrieved');
    }

    public function getCommand(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid command id is required', 400);
        }
        $cmd = $this->db->getManualCommand($id);
        if (!$cmd) {
            json_response(false, null, "Manual command #{$id} not found", 404);
        }
        $data = ['command' => $cmd];
        if (strtoupper((string)($cmd['status'] ?? '')) === 'DONE') {
            $data['snapshot'] = $this->db->getManualDeskSnapshot();
        }
        json_response(true, $data, 'Manual command retrieved');
    }

    public function enqueueCommand(array $body): void
    {
        $action = strtoupper(trim((string)($body['action'] ?? '')));
        if (!in_array($action, self::ALLOWED_ACTIONS, true)) {
            json_response(false, null, 'Invalid action. Allowed: ' . implode(', ', self::ALLOWED_ACTIONS), 400);
        }

        $payload = is_array($body['payload'] ?? null) ? $body['payload'] : [];

        if ($action === 'PLACE_ORDER') {
            $orderType = strtoupper(trim((string)($payload['order_type'] ?? '')));
            if (!in_array($orderType, self::ALLOWED_ORDER_TYPES, true)) {
                json_response(false, null, 'PLACE_ORDER requires valid order_type: ' . implode(', ', self::ALLOWED_ORDER_TYPES), 400);
            }
            $payload['order_type'] = $orderType;

            if (!isset($payload['sl_price']) || !is_numeric($payload['sl_price']) || (float)$payload['sl_price'] <= 0) {
                json_response(false, null, 'PLACE_ORDER requires a valid positive sl_price', 400);
            }
            $payload['sl_price'] = (float)$payload['sl_price'];

            $isPending = !in_array($orderType, ['BUY', 'SELL'], true);
            if ($isPending) {
                if (!isset($payload['entry_price']) || !is_numeric($payload['entry_price']) || (float)$payload['entry_price'] <= 0) {
                    json_response(false, null, "{$orderType} requires a valid positive entry_price", 400);
                }
                $payload['entry_price'] = (float)$payload['entry_price'];
            }
        } elseif ($action === 'ADD_SYMBOL' || $action === 'REMOVE_SYMBOL') {
            $sym = trim((string)($payload['symbol'] ?? ''));
            if ($sym === '') {
                json_response(false, null, "{$action} requires a non-empty symbol", 400);
            }
            $payload['symbol'] = $sym;
        } elseif ($action === 'SET_ACTIVE') {
            $mode = isset($payload['active_mode']) ? strtolower(trim((string)$payload['active_mode']))
                : (isset($payload['mode']) ? strtolower(trim((string)$payload['mode'])) : '');
            if ($mode !== '' && !in_array($mode, ['swing', 'intraday', 'scalp', 'custom'], true)) {
                json_response(false, null, 'Invalid active_mode. Use swing, intraday, scalp, or custom', 400);
            }
        } elseif (in_array($action, ['MODIFY_SL_TP', 'MOVE_BREAKEVEN', 'TRAIL_TP', 'CLOSE_POSITION', 'CANCEL_ORDER'], true)) {
            $ticket = (int)($payload['ticket'] ?? 0);
            if ($ticket <= 0) {
                json_response(false, null, "{$action} requires a valid ticket number", 400);
            }
            $payload['ticket'] = $ticket;
        } elseif ($action === 'TRAIL_CANDLE') {
            $ticket = (int)($payload['ticket'] ?? 0);
            if ($ticket <= 0) {
                json_response(false, null, 'TRAIL_CANDLE requires a valid ticket number', 400);
            }
            $payload['ticket'] = $ticket;
            $cnt = (int)($payload['candle_count'] ?? 1);
            $payload['candle_count'] = $cnt <= 1 ? 1 : 2;
        } elseif ($action === 'UNDO_TRAIL') {
            if (isset($payload['ticket']) && $payload['ticket'] !== '' && $payload['ticket'] !== null) {
                $ticket = (int)$payload['ticket'];
                if ($ticket <= 0) {
                    json_response(false, null, 'UNDO_TRAIL ticket must be a positive integer', 400);
                }
                $payload['ticket'] = $ticket;
            }
        } elseif ($action === 'ARM_MSS_TRIGGER') {
            $dir = strtoupper(trim((string)($payload['direction'] ?? '')));
            if (!in_array($dir, ['BUY', 'SELL'], true)) {
                json_response(false, null, 'ARM_MSS_TRIGGER requires direction BUY or SELL', 400);
            }
            $payload['direction'] = $dir;
            if (!isset($payload['poi_price']) || !is_numeric($payload['poi_price']) || (float)$payload['poi_price'] <= 0) {
                json_response(false, null, 'ARM_MSS_TRIGGER requires a positive poi_price', 400);
            }
            $payload['poi_price'] = (float)$payload['poi_price'];
            if (isset($payload['trigger_mode'])) {
                $tm = strtoupper(trim((string)$payload['trigger_mode']));
                $payload['trigger_mode'] = in_array($tm, ['POI_MSS', 'DIRECT_MSS'], true) ? $tm : 'POI_MSS';
            }
            if (isset($payload['mss_timeframe'])) {
                $payload['mss_timeframe'] = strtoupper(trim((string)$payload['mss_timeframe']));
            }
        } elseif ($action === 'UPDATE_MSS_TRIGGER') {
            $tid = (int)($payload['id'] ?? 0);
            if ($tid <= 0) {
                json_response(false, null, 'UPDATE_MSS_TRIGGER requires a valid trigger id', 400);
            }
            $payload['id'] = $tid;
            $hasPoi = isset($payload['poi_price']) && is_numeric($payload['poi_price']) && (float)$payload['poi_price'] > 0;
            $hasSl = isset($payload['sl_price']) && is_numeric($payload['sl_price']) && (float)$payload['sl_price'] > 0;
            $hasDz = isset($payload['dead_zone_price']) && is_numeric($payload['dead_zone_price']) && (float)$payload['dead_zone_price'] >= 0;
            $hasManualMss = isset($payload['manual_mss_price']) && is_numeric($payload['manual_mss_price']) && (float)$payload['manual_mss_price'] >= 0;
            if (!$hasPoi && !$hasSl && !$hasDz && !$hasManualMss) {
                json_response(false, null, 'UPDATE_MSS_TRIGGER requires a positive poi_price, sl_price, or non-negative dead_zone_price / manual_mss_price', 400);
            }
            if ($hasPoi) {
                $payload['poi_price'] = (float)$payload['poi_price'];
            }
            if ($hasSl) {
                $payload['sl_price'] = (float)$payload['sl_price'];
            }
            if ($hasDz) {
                $payload['dead_zone_price'] = (float)$payload['dead_zone_price'];
            }
            if ($hasManualMss) {
                $payload['manual_mss_price'] = (float)$payload['manual_mss_price'];
            }
        } elseif ($action === 'CANCEL_MSS_TRIGGER') {
            $tid = (int)($payload['id'] ?? 0);
            $sym = trim((string)($payload['symbol'] ?? ''));
            if ($tid <= 0 && $sym === '') {
                json_response(false, null, 'CANCEL_MSS_TRIGGER requires id or symbol', 400);
            }
            if ($tid > 0) {
                $payload['id'] = $tid;
            }
        } elseif ($action === 'FETCH_TRADE_SNAPSHOT') {
            $sym = trim((string)($payload['symbol'] ?? ''));
            if ($sym === '') {
                json_response(false, null, 'FETCH_TRADE_SNAPSHOT requires symbol', 400);
            }
            $payload['symbol'] = $sym;
            $payload['ticket'] = (int)($payload['ticket'] ?? 0);
        } elseif ($action === 'CONFIGURE_DESK') {
            $fromCapitalHub = !empty($payload['from_capital_hub']);
            unset($payload['from_capital_hub']);
            $reqAlloc = null;
            if (isset($payload['allocated_capital']) && is_numeric($payload['allocated_capital'])) {
                $reqAlloc = round((float)$payload['allocated_capital'], 2);
            } elseif (isset($payload['risk_config']['allocated_capital']) && is_numeric($payload['risk_config']['allocated_capital'])) {
                $reqAlloc = round((float)$payload['risk_config']['allocated_capital'], 2);
            }
            if ($reqAlloc !== null) {
                if ($reqAlloc <= 0) {
                    json_response(false, null, 'allocated_capital must be > 0', 400);
                }
                $budgets = $this->db->getDepartmentBudgets();
                $manualCap = round((float)($budgets['manual'] ?? 0.0), 2);
                if (!$fromCapitalHub && $reqAlloc > ($manualCap + 0.01)) {
                    json_response(false, ['manual_budget' => $manualCap], 'Manual Desk budget is controlled from Capital Allocation.', 400);
                }
                $liveBal = $this->getLiveBalanceUsd();
                $algoVal = $this->computeActiveAlgoValuation();
                $deskSnap = $this->db->getManualDeskSnapshot();
                $curAlloc = (float)($deskSnap['desk_summary']['allocated_capital'] ?? 0.0);
                if ($liveBal !== null && $reqAlloc > $curAlloc) {
                    $maxForDesk = round(max(0.0, $liveBal - $algoVal), 2);
                    if ($reqAlloc > ($maxForDesk + 0.01)) {
                        json_response(
                            false,
                            [
                                'live_balance_usd' => $liveBal,
                                'active_algo_valuation' => $algoVal,
                                'max_available_for_desk' => $maxForDesk,
                            ],
                            "Requested Manual Desk allocation ($" . number_format($reqAlloc, 2) . ") exceeds available pool ($" . number_format($maxForDesk, 2) . "). Active Algos: $" . number_format($algoVal, 2) . " / Live MT5 Balance: $" . number_format($liveBal, 2),
                            400
                        );
                    }
                }
            }
        }

        $cmd = $this->db->enqueueManualCommand($action, $payload);
        json_response(true, ['command' => $cmd], "Queued manual command #{$cmd['id']} ({$action})");
    }

    public function commandAck(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }
        $cmdId = (int)($body['command_id'] ?? 0);
        if ($cmdId <= 0) {
            json_response(false, null, 'command_id is required', 400);
        }
        $status = strtoupper((string)($body['status'] ?? 'DONE'));
        $message = (string)($body['message'] ?? '');
        $result = is_array($body['result'] ?? null) ? $body['result'] : null;

        if (is_array($result) && isset($result['snapshot']) && is_array($result['snapshot'])) {
            $this->db->saveManualDeskSnapshot($result['snapshot']);
            unset($result['snapshot']);
        }

        $ok = $this->db->ackManualCommand($cmdId, $status, $message, $result);
        json_response(true, ['command_id' => $cmdId, 'updated' => $ok], 'Manual command ack recorded');
    }

    public function pendingCommands(?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }
        $pending = $this->db->getPendingManualCommands(15);
        json_response(true, ['pending' => $pending], 'Pending manual commands retrieved');
    }
}
