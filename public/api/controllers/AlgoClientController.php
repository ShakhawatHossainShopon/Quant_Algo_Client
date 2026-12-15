<?php
declare(strict_types=1);

class AlgoClientController
{
    private Database $db;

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

    /**
     * Step 15.1 Conservation-of-Money Valuation:
     * Extract active client's live realized balance (`allocated_capital + realized_pnl`,
     * published by laptop engine as `cycle_balance` = `risk_model.current_balance`),
     * falling back to static `allocated_capital` only before first telemetry sync.
     */
    private function getClientCurrentValuation(array $client): float
    {
        $tel = is_array($client['telemetry'] ?? null) ? $client['telemetry'] : [];
        if (isset($tel['cycle_balance']) && is_numeric($tel['cycle_balance'])) {
            return round(max(0.0, (float)$tel['cycle_balance']), 2);
        }
        $ro = is_array($tel['risk_overview'] ?? null) ? $tel['risk_overview'] : [];
        if (isset($ro['cycle_balance']) && is_numeric($ro['cycle_balance'])) {
            return round(max(0.0, (float)$ro['cycle_balance']), 2);
        }
        if (isset($tel['current_balance']) && is_numeric($tel['current_balance'])) {
            return round(max(0.0, (float)$tel['current_balance']), 2);
        }
        return round(max(0.0, (float)($client['allocated_capital'] ?? 0.0)), 2);
    }

    private function getManualDeskValuation(): float
    {
        $snap = $this->db->getManualDeskSnapshot();
        $summary = is_array($snap['desk_summary'] ?? null) ? $snap['desk_summary'] : [];
        if (empty($summary)) {
            return 0.0;
        }
        $alloc = isset($summary['allocated_capital']) && is_numeric($summary['allocated_capital'])
            ? max(0.0, (float)$summary['allocated_capital']) : 0.0;
        $val = isset($summary['valuation_equity']) && is_numeric($summary['valuation_equity'])
            ? max(0.0, (float)$summary['valuation_equity']) : 0.0;
        return round(max($alloc, $val), 2);
    }

    private function computeActiveCapitalTotals(?array $clients = null, ?int $excludeClientId = null): array
    {
        $list = $clients ?? $this->db->listAlgoClients();
        $activeSymbols = [];
        $algoValuation = 0.0;
        $totalStarting = 0.0;
        foreach ($list as $c) {
            if ($excludeClientId !== null && (int)$c['id'] === $excludeClientId) {
                continue;
            }
            if (strtoupper((string)$c['status']) !== 'STOPPED') {
                $activeSymbols[] = $c['symbol'];
                $algoValuation += $this->getClientCurrentValuation($c);
                $totalStarting += (float)$c['allocated_capital'];
            }
        }
        $manualVal = $this->getManualDeskValuation();
        $totalValuation = $algoValuation + $manualVal;
        return [
            'active_symbols' => array_values(array_unique($activeSymbols)),
            'algo_allocated_valuation' => round($algoValuation, 2),
            'manual_desk_valuation' => $manualVal,
            'total_allocated_valuation' => round($totalValuation, 2),
            'total_starting_allocated' => round($totalStarting + $manualVal, 2),
        ];
    }

    public function listAll(): void
    {
        $clients = $this->db->listAlgoClients();
        $totals = $this->computeActiveCapitalTotals($clients);
        $totalValuation = $totals['total_allocated_valuation'];
        $algoValuation = $totals['algo_allocated_valuation'];
        $totalStarting = $totals['total_starting_allocated'];
        $liveBal = $this->getLiveBalanceUsd();
        $remainingUnallocated = ($liveBal !== null) ? round(max(0.0, $liveBal - $totalValuation), 2) : null;
        $budgets = $this->db->getDepartmentBudgets();
        $algoBudget = round((float)($budgets['algo'] ?? 0.0), 2);
        $algoBudgetRemaining = round(max(0.0, $algoBudget - $algoValuation), 2);
        $mode = $this->db->getSetting('mt5_account_mode', 'UNKNOWN');

        json_response(true, [
            'clients' => $clients,
            'active_symbols' => $totals['active_symbols'],
            'algo_budget' => $algoBudget,
            'algo_budget_used' => $algoValuation,
            'algo_budget_remaining' => $algoBudgetRemaining,
            'total_allocated_valuation' => $totalValuation,
            'total_starting_allocated' => $totalStarting,
            'total_allocated' => $totalValuation,
            'live_balance_usd' => $liveBal,
            'remaining_unallocated' => $remainingUnallocated,
            'unallocated_balance_usd' => $remainingUnallocated,
            'mt5_account_mode' => $mode,
        ], 'Algo clients retrieved');
    }

    public function getOne(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid Algo Client id required', 400);
        }
        $client = $this->db->getAlgoClient($id);
        if (!$client) {
            json_response(false, null, "Algo Client #{$id} not found", 404);
        }
        $totals = $this->computeActiveCapitalTotals();
        $liveBal = $this->getLiveBalanceUsd();
        $remUnalloc = ($liveBal !== null) ? round(max(0.0, $liveBal - $totals['total_allocated_valuation']), 2) : null;
        $budgets = $this->db->getDepartmentBudgets();
        $algoBudget = round((float)($budgets['algo'] ?? 0.0), 2);
        $algoUsed = $totals['algo_allocated_valuation'];
        json_response(true, [
            'client' => $client,
            'algo_budget' => $algoBudget,
            'algo_budget_used' => $algoUsed,
            'algo_budget_remaining' => round(max(0.0, $algoBudget - $algoUsed), 2),
            'total_allocated_valuation' => $totals['total_allocated_valuation'],
            'total_starting_allocated' => $totals['total_starting_allocated'],
            'total_allocated' => $totals['total_allocated_valuation'],
            'remaining_unallocated' => $remUnalloc,
            'unallocated_balance_usd' => $remUnalloc,
            'live_balance_usd' => $liveBal,
            'mt5_account_mode' => $this->db->getSetting('mt5_account_mode', 'UNKNOWN'),
        ], 'Algo client retrieved');
    }

    public function create(array $body): void
    {
        $symbol = trim((string)($body['symbol'] ?? ''));
        $timeframe = strtoupper(trim((string)($body['timeframe'] ?? 'M5')));
        $name = trim((string)($body['name'] ?? ''));

        if ($symbol === '') {
            json_response(false, null, 'MT5 symbol is required', 400);
        }
        $allowedTf = ['M1', 'M5', 'M15', 'M30', 'H1', 'H4', 'D1'];
        if (!in_array($timeframe, $allowedTf, true)) {
            json_response(false, null, 'Invalid timeframe. Allowed: ' . implode(', ', $allowedTf), 400);
        }
        if ($name === '') {
            $name = "{$symbol} {$timeframe} Algo";
        }
        $name = substr($name, 0, 120);

        // HARD GUARD 1: Strict 1 Asset = 1 Active Algo Client
        $conflict = $this->db->getActiveAlgoClientBySymbol($symbol);
        if ($conflict) {
            json_response(
                false,
                ['conflict_client_id' => $conflict['id'], 'symbol' => $symbol],
                "1 Asset = 1 Active Algo Rule: {$symbol} is already active on Algo #{$conflict['id']} ({$conflict['name']}). Stop it first or choose another asset.",
                409
            );
        }

        $riskCfg = is_array($body['risk_config'] ?? null) ? $body['risk_config'] : [];
        $ddCfg = is_array($body['daily_drawdown_config'] ?? null) ? $body['daily_drawdown_config'] : [];
        $stratCfg = is_array($body['strategy_config'] ?? null) ? $body['strategy_config'] : [];
        $sizerCfg = is_array($body['position_sizer_config'] ?? null) ? $body['position_sizer_config'] : [];

        $allocated = isset($riskCfg['allocated_capital']) && is_numeric($riskCfg['allocated_capital'])
            ? round((float)$riskCfg['allocated_capital'], 2) : 0.0;
        $target = isset($riskCfg['profit_target']) && is_numeric($riskCfg['profit_target'])
            ? round((float)$riskCfg['profit_target'], 2) : round($allocated * 1.1, 2);
        $floor = isset($riskCfg['terminal_floor']) && is_numeric($riskCfg['terminal_floor'])
            ? round((float)$riskCfg['terminal_floor'], 2) : round($allocated * 0.9, 2);

        if ($allocated <= 0 || $target <= $allocated || $floor < 0 || $floor >= $allocated) {
            json_response(false, null, 'Invalid Risk Model bounds: require 0 <= floor < allocated_capital < profit_target', 400);
        }

        // HARD GUARD 2 (2-Level Department Budget + Live MT5 Balance)
        $liveBal = $this->getLiveBalanceUsd();
        $totals = $this->computeActiveCapitalTotals();
        $existingValuation = $totals['total_allocated_valuation'];
        $algoUsed = $totals['algo_allocated_valuation'];
        $budgets = $this->db->getDepartmentBudgets();
        $algoCap = round((float)($budgets['algo'] ?? 0.0), 2);
        if (($algoUsed + $allocated) > ($algoCap + 0.01)) {
            json_response(
                false,
                [
                    'algo_budget' => $algoCap,
                    'algo_budget_used' => $algoUsed,
                    'algo_budget_remaining' => round(max(0.0, $algoCap - $algoUsed), 2),
                ],
                "Exceeds Algo Department Budget ($" . number_format($algoCap, 2) . "). Increase Algo Budget in Capital Allocation.",
                400
            );
        }
        if ($liveBal !== null) {
            $rem = round(max(0.0, $liveBal - $existingValuation), 2);
            if ($allocated > ($rem + 0.01)) {
                json_response(
                    false,
                    [
                        'live_balance_usd' => $liveBal,
                        'total_allocated_valuation' => $existingValuation,
                        'remaining_unallocated' => $rem,
                    ],
                    "New allocation ($" . number_format($allocated, 2) . ") exceeds Remaining Unallocated ($" . number_format($rem, 2) . "). Active Algo Equity: $" . number_format($existingValuation, 2) . " / Live MT5 Balance: $" . number_format($liveBal, 2),
                    400
                );
            }
        }

        $fullConfig = [
            'name' => $name,
            'symbol' => $symbol,
            'timeframe' => $timeframe,
            'risk_model_id' => trim((string)($body['risk_model_id'] ?? 'four_step_dynamic_risk_model')),
            'risk_config' => $riskCfg,
            'position_sizer_id' => trim((string)($body['position_sizer_id'] ?? 'universal_position_sizer')),
            'position_sizer_config' => $sizerCfg,
            'daily_drawdown_id' => trim((string)($body['daily_drawdown_id'] ?? 'daily_trade_safeguard')),
            'daily_drawdown_config' => $ddCfg,
            'daily_bias_id' => trim((string)($body['daily_bias_id'] ?? 'ict_d1_daily_bias')),
            'daily_bias_config' => is_array($body['daily_bias_config'] ?? null) ? $body['daily_bias_config'] : ['enforce_filter' => 1],
            'market_analysis_id' => trim((string)($body['market_analysis_id'] ?? 'market_structure_liquidity_marking')),
            'market_analysis_config' => is_array($body['market_analysis_config'] ?? null) ? $body['market_analysis_config'] : [],
            'strategy_id' => trim((string)($body['strategy_id'] ?? 'ema_pullback_ms_mss_less_dd')),
            'strategy_config' => $stratCfg,
        ];

        $client = $this->db->createAlgoClient($name, $symbol, $timeframe, $allocated, $fullConfig);
        $cmd = $this->db->enqueueAlgoCommand($client['id'], 'CREATE_START', $fullConfig);

        json_response(true, ['client' => $client, 'command' => $cmd], "Algo Client #{$client['id']} created & starting on {$symbol} (Magic {$client['magic_number']})");
    }

    public function action(int $id, array $body): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid Algo Client id required', 400);
        }
        $client = $this->db->getAlgoClient($id);
        if (!$client) {
            json_response(false, null, "Algo Client #{$id} not found", 404);
        }

        $act = strtolower(trim((string)($body['action'] ?? '')));
        $map = [
            'pause' => 'PAUSE',
            'resume' => 'RESUME',
            'stop' => 'STOP',
            'force_close' => 'FORCE_CLOSE_OPEN',
            'rollover' => 'ROLLOVER',
        ];
        if (!isset($map[$act])) {
            json_response(false, null, 'Invalid action. Allowed: pause, resume, stop, force_close, rollover', 400);
        }

        if ($act === 'resume' && strtoupper($client['status']) === 'STOPPED') {
            $conflict = $this->db->getActiveAlgoClientBySymbol($client['symbol'], $id);
            if ($conflict) {
                json_response(false, null, "Cannot resume: {$client['symbol']} is currently active on Algo #{$conflict['id']}", 409);
            }
            $liveBal = $this->getLiveBalanceUsd();
            $otherTotals = $this->computeActiveCapitalTotals(null, $id);
            $thisVal = $this->getClientCurrentValuation($client);
            $budgets = $this->db->getDepartmentBudgets();
            $algoCap = round((float)($budgets['algo'] ?? 0.0), 2);
            if (($otherTotals['algo_allocated_valuation'] + $thisVal) > ($algoCap + 0.01)) {
                json_response(
                    false,
                    null,
                    "Exceeds Algo Department Budget ($" . number_format($algoCap, 2) . "). Increase Algo Budget in Capital Allocation.",
                    400
                );
            }
            if ($liveBal !== null && ($otherTotals['total_allocated_valuation'] + $thisVal) > ($liveBal + 0.01)) {
                json_response(false, null, 'Cannot resume: total active equity would exceed Live MT5 Balance', 400);
            }
        }

        $payload = [];
        if ($act === 'rollover' && isset($body['new_allocated_capital']) && is_numeric($body['new_allocated_capital'])) {
            $payload['new_allocated_capital'] = round((float)$body['new_allocated_capital'], 2);
        }

        // Optimistically update status for immediate UX feedback on pause/stop
        if ($act === 'pause') {
            $this->db->updateAlgoClientStatus($id, 'PAUSED');
        } elseif ($act === 'stop') {
            $this->db->updateAlgoClientStatus($id, 'STOPPED');
        }

        $cmd = $this->db->enqueueAlgoCommand($id, $map[$act], $payload);
        $updated = $this->db->getAlgoClient($id);

        json_response(true, ['client' => $updated, 'command' => $cmd], "Queued {$map[$act]} for Algo #{$id}");
    }

    public function updateConfig(int $id, array $body): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid Algo Client id required', 400);
        }
        $client = $this->db->getAlgoClient($id);
        if (!$client) {
            json_response(false, null, "Algo Client #{$id} not found", 404);
        }

        $cfg = $client['config'] ?? [];
        foreach (['risk_config', 'daily_drawdown_config', 'strategy_config', 'position_sizer_config'] as $k) {
            if (isset($body[$k]) && is_array($body[$k])) {
                $cfg[$k] = $body[$k];
            }
        }

        $allocated = isset($cfg['risk_config']['allocated_capital']) && is_numeric($cfg['risk_config']['allocated_capital'])
            ? round((float)$cfg['risk_config']['allocated_capital'], 2)
            : (float)$client['allocated_capital'];

        if (strtoupper($client['status']) !== 'STOPPED') {
            $liveBal = $this->getLiveBalanceUsd();
            $allTotals = $this->computeActiveCapitalTotals();
            $otherTotals = $this->computeActiveCapitalTotals(null, $id);
            $thisVal = $this->getClientCurrentValuation($client);
            $budgets = $this->db->getDepartmentBudgets();
            $algoCap = round((float)($budgets['algo'] ?? 0.0), 2);
            if (($otherTotals['algo_allocated_valuation'] + $allocated) > ($algoCap + 0.01)) {
                json_response(
                    false,
                    null,
                    "Exceeds Algo Department Budget ($" . number_format($algoCap, 2) . "). Increase Algo Budget in Capital Allocation.",
                    400
                );
            }
            if ($liveBal !== null) {
                $remUnalloc = round(max(0.0, $liveBal - $allTotals['total_allocated_valuation']), 2);
                $maxAllowed = round($remUnalloc + $thisVal, 2);
                if ($allocated > ($maxAllowed + 0.01)) {
                    json_response(
                        false,
                        null,
                        "Updated allocation ($" . number_format($allocated, 2) . ") exceeds available reserve + this client's valuation ($" . number_format($maxAllowed, 2) . ")",
                        400
                    );
                }
            }
        }

        $updated = $this->db->updateAlgoClientConfig($id, $allocated, $cfg);
        $cmd = $this->db->enqueueAlgoCommand($id, 'UPDATE_CONFIG', $cfg);

        json_response(true, ['client' => $updated, 'command' => $cmd], "Config update queued for Algo #{$id}");
    }

    public function delete(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid Algo Client id required', 400);
        }
        $client = $this->db->getAlgoClient($id);
        if (!$client) {
            json_response(false, null, "Algo Client #{$id} not found", 404);
        }

        if (strtoupper($client['status']) !== 'STOPPED') {
            json_response(false, null, 'Stop this Algo Client before deleting it', 400);
        }
        $openCount = isset($client['telemetry']['open_trades_count']) ? (int)$client['telemetry']['open_trades_count'] : 0;
        if ($openCount > 0) {
            json_response(false, null, "Cannot delete: {$openCount} open MT5 position(s) still active. Force-close or wait for SL/TP first.", 400);
        }

        $this->db->enqueueAlgoCommand($id, 'DELETE', []);
        $this->db->deleteAlgoClient($id);
        json_response(true, ['id' => $id, 'deleted' => true], "Deleted Algo Client #{$id}");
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
        $ok = $this->db->ackAlgoCommand($cmdId, $status, $message);
        json_response(true, ['command_id' => $cmdId, 'updated' => $ok], 'Algo command ack recorded');
    }
}
