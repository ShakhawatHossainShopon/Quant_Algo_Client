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
                $cSyms = (is_array($c['symbols'] ?? null) && !empty($c['symbols'])) ? $c['symbols'] : [$c['symbol']];
                foreach ($cSyms as $cs) {
                    $activeSymbols[] = (string)$cs;
                }
                $algoValuation += $this->getClientCurrentValuation($c);
                $totalStarting += (float)$c['allocated_capital'];
            }
        }
        $manualVal = $this->getManualDeskValuation();
        $totalValuation = $algoValuation + $manualVal;
        return [
            'active_symbols' => array_values(array_unique($activeSymbols)),
            'algo_allocated_capital' => round($totalStarting, 2),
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
        $algoAllocated = $totals['algo_allocated_capital'];
        $algoValuation = $totals['algo_allocated_valuation'];
        $totalStarting = $totals['total_starting_allocated'];
        $liveBal = $this->getLiveBalanceUsd();
        $poolSummary = ($liveBal !== null) ? $this->db->computeAppFreePoolSummary((float)$liveBal) : null;
        $capBase = $poolSummary ? $poolSummary['app_capital_usd'] : $liveBal;
        $remainingUnallocated = ($poolSummary && $poolSummary['is_fixed_active'])
            ? $poolSummary['unbudgeted_free_pool']
            : (($capBase !== null) ? round(max(0.0, $capBase - $totalValuation), 2) : null);
        $budgets = $this->db->getDepartmentBudgets();
        $algoBudget = round((float)($budgets['algo'] ?? 0.0), 2);
        $algoBudgetRemaining = round(max(0.0, $algoBudget - $algoAllocated), 2);
        $mode = $this->db->getSetting('mt5_account_mode', 'UNKNOWN');

        json_response(true, [
            'clients' => $clients,
            'active_symbols' => $totals['active_symbols'],
            'algo_budget' => $algoBudget,
            'algo_budget_used' => $algoAllocated,
            'algo_used_valuation' => $algoValuation,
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

    public function analytics(): void
    {
        $clients = $this->db->listAlgoClients();
        $budgets = $this->db->getDepartmentBudgets();
        $algoBudget = round((float)($budgets['algo'] ?? 0.0), 2);

        $running = 0;
        $paused = 0;
        $stopped = 0;
        $totAlloc = 0.0;
        $totVal = 0.0;
        $totReal = 0.0;
        $totFloat = 0.0;
        $totNet = 0.0;
        $totTrades = 0;
        $totWins = 0;
        $totLosses = 0;
        $grossWin = 0.0;
        $grossLoss = 0.0;

        $perfRows = [];
        $byStrategy = [];
        $bySymbol = [];
        $allTrades = [];

        foreach ($clients as $c) {
            $status = strtoupper((string)($c['status'] ?? 'STOPPED'));
            if ($status === 'RUNNING') $running++;
            elseif ($status === 'PAUSED') $paused++;
            else $stopped++;

            $isActive = $status !== 'STOPPED';
            $alloc = round(max(0.0, (float)($c['allocated_capital'] ?? 0.0)), 2);
            $val = $isActive ? $this->getClientCurrentValuation($c) : $alloc;
            $tel = is_array($c['telemetry'] ?? null) ? $c['telemetry'] : [];
            $stats = is_array($tel['stats'] ?? null) ? $tel['stats'] : [];

            $realPnl = isset($tel['realized_pnl']) && is_numeric($tel['realized_pnl']) ? round((float)$tel['realized_pnl'], 2) : 0.0;
            $fltPnl = isset($tel['floating_pnl']) && is_numeric($tel['floating_pnl']) ? round((float)$tel['floating_pnl'], 2) : 0.0;
            $netPnl = isset($tel['net_pnl']) && is_numeric($tel['net_pnl']) ? round((float)$tel['net_pnl'], 2) : round($realPnl + $fltPnl, 2);
            $roiPct = $alloc > 0 ? round(($netPnl / $alloc) * 100.0, 2) : 0.0;

            $trades = (int)($stats['total_trades'] ?? 0);
            $wins = (int)($stats['wins'] ?? 0);
            $losses = isset($stats['losses']) ? (int)$stats['losses'] : max(0, $trades - $wins);
            $wr = isset($stats['win_rate_pct']) && is_numeric($stats['win_rate_pct'])
                ? round((float)$stats['win_rate_pct'], 1)
                : ($trades > 0 ? round(($wins / $trades) * 100.0, 1) : 0.0);
            $pf = isset($stats['profit_factor']) && is_numeric($stats['profit_factor']) ? round((float)$stats['profit_factor'], 2) : 0.0;
            $maxDd = isset($stats['max_drawdown_pct']) && is_numeric($stats['max_drawdown_pct']) ? round((float)$stats['max_drawdown_pct'], 2) : 0.0;

            $openPos = is_array($tel['open_positions'] ?? null) ? $tel['open_positions'] : [];
            $eqCurve = is_array($tel['equity_curve'] ?? null) ? $tel['equity_curve'] : [];
            $recTrades = is_array($tel['trades'] ?? null)
                ? $tel['trades']
                : (is_array($tel['recent_trades'] ?? null) ? $tel['recent_trades'] : []);

            $cGrossW = 0.0;
            $cGrossL = 0.0;
            foreach ($recTrades as $rt) {
                if (!is_array($rt)) continue;
                $pVal = isset($rt['pnl']) && is_numeric($rt['pnl']) ? round((float)$rt['pnl'], 2) : null;
                if ($pVal !== null) {
                    if ($pVal > 0) $cGrossW += $pVal;
                    elseif ($pVal < 0) $cGrossL += abs($pVal);
                }
                $allTrades[] = [
                    'algo_id' => (int)($c['id'] ?? 0),
                    'algo_name' => (string)($c['name'] ?? ''),
                    'symbol' => (string)($rt['symbol'] ?? $c['symbol'] ?? ''),
                    'timeframe' => (string)($c['timeframe'] ?? ''),
                    'direction' => strtoupper((string)($rt['direction'] ?? $rt['side'] ?? $rt['type'] ?? '')),
                    'pnl' => $pVal ?? 0.0,
                    'closed_at' => (string)($rt['closed_at'] ?? $rt['time'] ?? ''),
                ];
            }
            if ($pf <= 0 && ($cGrossW > 0 || $cGrossL > 0)) {
                $pf = $cGrossL > 0 ? round($cGrossW / $cGrossL, 2) : ($cGrossW > 0 ? 99.0 : 0.0);
            }
            $grossWin += $cGrossW;
            $grossLoss += $cGrossL;

            if ($isActive) {
                $totAlloc += $alloc;
                $totVal += $val;
            }
            $totReal += $realPnl;
            $totFloat += $fltPnl;
            $totNet += $netPnl;
            $totTrades += $trades;
            $totWins += $wins;
            $totLosses += $losses;

            $stratName = trim((string)($c['strategy_name'] ?? $c['strategy'] ?? $tel['strategy_name'] ?? 'Custom Strategy'));
            if ($stratName === '') $stratName = 'Custom Strategy';
            $sym = strtoupper(trim((string)($c['symbol'] ?? 'UNKNOWN')));
            if ($sym === '') $sym = 'UNKNOWN';

            if (!isset($byStrategy[$stratName])) {
                $byStrategy[$stratName] = ['strategy' => $stratName, 'clients' => 0, 'allocated_usd' => 0.0, 'net_pnl_usd' => 0.0, 'trades' => 0, 'wins' => 0];
            }
            $byStrategy[$stratName]['clients']++;
            $byStrategy[$stratName]['allocated_usd'] = round($byStrategy[$stratName]['allocated_usd'] + $alloc, 2);
            $byStrategy[$stratName]['net_pnl_usd'] = round($byStrategy[$stratName]['net_pnl_usd'] + $netPnl, 2);
            $byStrategy[$stratName]['trades'] += $trades;
            $byStrategy[$stratName]['wins'] += $wins;

            if (!isset($bySymbol[$sym])) {
                $bySymbol[$sym] = ['symbol' => $sym, 'clients' => 0, 'allocated_usd' => 0.0, 'net_pnl_usd' => 0.0, 'trades' => 0, 'wins' => 0];
            }
            $bySymbol[$sym]['clients']++;
            $bySymbol[$sym]['allocated_usd'] = round($bySymbol[$sym]['allocated_usd'] + $alloc, 2);
            $bySymbol[$sym]['net_pnl_usd'] = round($bySymbol[$sym]['net_pnl_usd'] + $netPnl, 2);
            $bySymbol[$sym]['trades'] += $trades;
            $bySymbol[$sym]['wins'] += $wins;

            $perfRows[] = [
                'id' => (int)($c['id'] ?? 0),
                'name' => (string)($c['name'] ?? ''),
                'symbol' => $sym,
                'timeframe' => (string)($c['timeframe'] ?? ''),
                'strategy_name' => $stratName,
                'status' => $status,
                'allocated_capital' => $alloc,
                'valuation' => $val,
                'realized_pnl' => $realPnl,
                'floating_pnl' => $fltPnl,
                'net_pnl' => $netPnl,
                'roi_pct' => $roiPct,
                'total_trades' => $trades,
                'wins' => $wins,
                'losses' => $losses,
                'win_rate_pct' => $wr,
                'profit_factor' => $pf,
                'max_drawdown_pct' => $maxDd,
                'open_positions' => count($openPos),
                'equity_curve' => array_slice($eqCurve, -120),
                'created_at' => (string)($c['created_at'] ?? ''),
            ];
        }

        usort($perfRows, fn($a, $b) => $b['net_pnl'] <=> $a['net_pnl']);

        $stratList = array_values(array_map(function ($s) {
            $s['roi_pct'] = $s['allocated_usd'] > 0 ? round(($s['net_pnl_usd'] / $s['allocated_usd']) * 100.0, 2) : 0.0;
            $s['win_rate_pct'] = $s['trades'] > 0 ? round(($s['wins'] / $s['trades']) * 100.0, 1) : 0.0;
            return $s;
        }, $byStrategy));
        usort($stratList, fn($a, $b) => $b['net_pnl_usd'] <=> $a['net_pnl_usd']);

        $symList = array_values(array_map(function ($s) {
            $s['roi_pct'] = $s['allocated_usd'] > 0 ? round(($s['net_pnl_usd'] / $s['allocated_usd']) * 100.0, 2) : 0.0;
            $s['win_rate_pct'] = $s['trades'] > 0 ? round(($s['wins'] / $s['trades']) * 100.0, 1) : 0.0;
            return $s;
        }, $bySymbol));
        usort($symList, fn($a, $b) => $b['net_pnl_usd'] <=> $a['net_pnl_usd']);

        usort($allTrades, function ($a, $b) {
            $ta = strtotime($a['closed_at'] ?: '1970-01-01') ?: 0;
            $tb = strtotime($b['closed_at'] ?: '1970-01-01') ?: 0;
            return $ta <=> $tb;
        });
        $combinedCurve = [];
        $cum = 0.0;
        foreach ($allTrades as $idx => $tr) {
            $cum = round($cum + (float)$tr['pnl'], 2);
            $ts = strtotime($tr['closed_at'] ?: '') ?: (time() - (count($allTrades) - $idx) * 3600);
            $combinedCurve[] = [
                'ts' => $ts,
                'time' => $tr['closed_at'],
                'cum_pnl' => $cum,
                'pnl' => (float)$tr['pnl'],
                'algo_name' => $tr['algo_name'],
                'symbol' => $tr['symbol'],
            ];
        }
        $recentDesc = array_slice(array_reverse($allTrades), 0, 50);

        $combWr = $totTrades > 0 ? round(($totWins / $totTrades) * 100.0, 1) : 0.0;
        $combPf = $grossLoss > 0 ? round($grossWin / $grossLoss, 2) : ($grossWin > 0 ? 99.0 : 0.0);
        $combRoi = $totAlloc > 0 ? round(($totNet / $totAlloc) * 100.0, 2) : 0.0;
        $utilPct = $algoBudget > 0 ? round(min(100.0, ($totAlloc / $algoBudget) * 100.0), 1) : 0.0;

        $bestAlgo = !empty($perfRows) ? $perfRows[0] : null;
        $worstAlgo = count($perfRows) > 1 ? $perfRows[count($perfRows) - 1] : null;

        json_response(true, [
            'summary' => [
                'algo_budget_usd' => $algoBudget,
                'algo_budget_used_usd' => round($totAlloc, 2),
                'algo_budget_remaining_usd' => round(max(0.0, $algoBudget - $totAlloc), 2),
                'utilization_pct' => $utilPct,
                'total_clients' => count($clients),
                'running_clients' => $running,
                'paused_clients' => $paused,
                'stopped_clients' => $stopped,
                'total_allocated_usd' => round($totAlloc, 2),
                'total_valuation_usd' => round($totVal, 2),
                'combined_realized_pnl_usd' => round($totReal, 2),
                'combined_floating_pnl_usd' => round($totFloat, 2),
                'combined_net_pnl_usd' => round($totNet, 2),
                'combined_roi_pct' => $combRoi,
                'total_trades' => $totTrades,
                'total_wins' => $totWins,
                'total_losses' => $totLosses,
                'win_rate_pct' => $combWr,
                'profit_factor' => $combPf,
                'best_algo' => $bestAlgo ? ['name' => $bestAlgo['name'], 'symbol' => $bestAlgo['symbol'], 'net_pnl' => $bestAlgo['net_pnl'], 'roi_pct' => $bestAlgo['roi_pct']] : null,
                'worst_algo' => $worstAlgo ? ['name' => $worstAlgo['name'], 'symbol' => $worstAlgo['symbol'], 'net_pnl' => $worstAlgo['net_pnl'], 'roi_pct' => $worstAlgo['roi_pct']] : null,
            ],
            'clients' => $perfRows,
            'by_strategy' => $stratList,
            'by_symbol' => $symList,
            'combined_curve' => $combinedCurve,
            'recent_trades' => $recentDesc,
        ], 'Algo analytics retrieved');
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
        $algoUsed = $totals['algo_allocated_capital'];
        json_response(true, [
            'client' => $client,
            'algo_budget' => $algoBudget,
            'algo_budget_used' => $algoUsed,
            'algo_used_valuation' => $totals['algo_allocated_valuation'],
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
        $rawMode = strtolower(trim((string)($body['asset_mode'] ?? 'single')));
        $rawSymbols = [];
        if (isset($body['symbols']) && is_array($body['symbols'])) {
            $seen = [];
            foreach ($body['symbols'] as $sv) {
                $st = trim((string)$sv);
                if ($st !== '' && !isset($seen[strtoupper($st)])) {
                    $seen[strtoupper($st)] = true;
                    $rawSymbols[] = $st;
                }
            }
        }
        $singleSym = trim((string)($body['symbol'] ?? ''));
        if (empty($rawSymbols) && $singleSym !== '') {
            $rawSymbols = [$singleSym];
        }
        $assetMode = ($rawMode === 'multi' || count($rawSymbols) > 1) ? 'multi' : 'single';
        if ($assetMode === 'multi') {
            if (count($rawSymbols) < 2 || count($rawSymbols) > 5) {
                json_response(false, null, 'Multi-Asset mode requires between 2 and 5 unique MT5 symbols', 400);
            }
        } elseif (empty($rawSymbols)) {
            json_response(false, null, 'MT5 symbol is required', 400);
        }

        $symbol = $rawSymbols[0];
        $timeframe = strtoupper(trim((string)($body['timeframe'] ?? 'M5')));
        $name = trim((string)($body['name'] ?? ''));

        $allowedTf = ['M1', 'M5', 'M15', 'M30', 'H1', 'H4', 'D1'];
        if (!in_array($timeframe, $allowedTf, true)) {
            json_response(false, null, 'Invalid timeframe. Allowed: ' . implode(', ', $allowedTf), 400);
        }
        if ($name === '') {
            if ($assetMode === 'multi') {
                $shortList = implode(', ', array_slice($rawSymbols, 0, 3)) . (count($rawSymbols) > 3 ? ' +' . (count($rawSymbols) - 3) : '');
                $name = "Multi (" . count($rawSymbols) . "): {$shortList} {$timeframe}";
            } else {
                $name = "{$symbol} {$timeframe} Algo";
            }
        }
        $name = substr($name, 0, 120);

        // HARD GUARD 1: Strict 1 Asset = 1 Active Algo Client (checked across ALL symbols)
        foreach ($rawSymbols as $chkSym) {
            $conflict = $this->db->getActiveAlgoClientBySymbol($chkSym);
            if ($conflict) {
                json_response(
                    false,
                    ['conflict_client_id' => $conflict['id'], 'symbol' => $chkSym],
                    "1 Asset = 1 Active Algo Rule: {$chkSym} is already active on Algo #{$conflict['id']} ({$conflict['name']}). Stop it first or choose another asset.",
                    409
                );
            }
        }

        $riskCfg = is_array($body['risk_config'] ?? null) ? $body['risk_config'] : [];
        if ($assetMode === 'multi') {
            $riskCfg['max_open_per_asset'] = 1;
            $mot = isset($riskCfg['max_open_trades']) ? (int)$riskCfg['max_open_trades'] : count($rawSymbols);
            $riskCfg['max_open_trades'] = max(1, min(5, $mot));
        }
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
        $algoUsed = $totals['algo_allocated_capital'];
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
            'asset_mode' => $assetMode,
            'symbols' => $rawSymbols,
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
            $resumeSyms = (is_array($client['symbols'] ?? null) && !empty($client['symbols'])) ? $client['symbols'] : [$client['symbol']];
            foreach ($resumeSyms as $rsym) {
                $conflict = $this->db->getActiveAlgoClientBySymbol((string)$rsym, $id);
                if ($conflict) {
                    json_response(false, null, "Cannot resume: {$rsym} is currently active on Algo #{$conflict['id']}", 409);
                }
            }
            $liveBal = $this->getLiveBalanceUsd();
            $otherTotals = $this->computeActiveCapitalTotals(null, $id);
            $thisVal = $this->getClientCurrentValuation($client);
            $thisAlloc = round(max(0.0, (float)($client['allocated_capital'] ?? 0.0)), 2);
            $budgets = $this->db->getDepartmentBudgets();
            $algoCap = round((float)($budgets['algo'] ?? 0.0), 2);
            if (($otherTotals['algo_allocated_capital'] + $thisAlloc) > ($algoCap + 0.01)) {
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
            if (($otherTotals['algo_allocated_capital'] + $allocated) > ($algoCap + 0.01)) {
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
