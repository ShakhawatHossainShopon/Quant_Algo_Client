<?php
declare(strict_types=1);

class CapitalController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function extractClientValuation(array $client): float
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

    private function readMt5AccountDetails(): array
    {
        $snap = $this->db->getSnapshot();
        $mc = !empty($snap['mt5_connection_json']) ? json_decode((string)$snap['mt5_connection_json'], true) : [];
        $acc = !empty($snap['account_json']) ? json_decode((string)$snap['account_json'], true) : [];
        $mc = is_array($mc) ? $mc : [];
        $acc = is_array($acc) ? $acc : [];

        $mt5Balance = 0.0;
        if (isset($mc['balance_usd']) && is_numeric($mc['balance_usd'])) {
            $mt5Balance = round((float)$mc['balance_usd'], 2);
        } elseif (isset($acc['balance_usd']) && is_numeric($acc['balance_usd'])) {
            $mt5Balance = round((float)$acc['balance_usd'], 2);
        } elseif (isset($acc['balance']) && is_numeric($acc['balance'])) {
            $mt5Balance = round((float)$acc['balance'], 2);
        }

        $mt5Equity = $mt5Balance;
        if (isset($mc['equity_usd']) && is_numeric($mc['equity_usd'])) {
            $mt5Equity = round((float)$mc['equity_usd'], 2);
        } elseif (isset($acc['equity_usd']) && is_numeric($acc['equity_usd'])) {
            $mt5Equity = round((float)$acc['equity_usd'], 2);
        } elseif (isset($acc['equity']) && is_numeric($acc['equity'])) {
            $mt5Equity = round((float)$acc['equity'], 2);
        }

        $mt5Margin = isset($acc['margin']) && is_numeric($acc['margin']) ? round((float)$acc['margin'], 2) : 0.0;
        $mt5MarginFree = isset($acc['margin_free']) && is_numeric($acc['margin_free'])
            ? round((float)$acc['margin_free'], 2)
            : round(max(0.0, $mt5Equity - $mt5Margin), 2);

        $accountMode = (string)$this->db->getSetting('mt5_account_mode', '');
        if ($accountMode === '' || strtoupper($accountMode) === 'UNKNOWN') {
            $accountMode = strtoupper((string)($mc['account_mode'] ?? $acc['trade_mode'] ?? 'UNKNOWN'));
        }

        return [
            'balance' => $mt5Balance,
            'equity' => $mt5Equity,
            'margin' => $mt5Margin,
            'margin_free' => $mt5MarginFree,
            'mode' => $accountMode,
        ];
    }

    public function overview(): void
    {
        $mt5 = $this->readMt5AccountDetails();
        $mt5Balance = $mt5['balance'];
        $mt5Equity = $mt5['equity'];
        $deptBudgets = $this->db->getDepartmentBudgets();

        // Algo Clients Aggregation + Equity Points
        $clients = $this->db->listAlgoClients();
        $algoAllocated = 0.0;
        $algoUsedValuation = 0.0;
        $algoRealizedPnl = 0.0;
        $algoFloatingPnl = 0.0;
        $algoNetPnl = 0.0;
        $algoTotalTrades = 0;
        $algoWins = 0;
        $algoBreakdown = [];
        $algoEquityPoints = [];
        $rawTradeEvents = [];

        foreach ($clients as $c) {
            $status = strtoupper((string)($c['status'] ?? 'STOPPED'));
            $isActive = $status !== 'STOPPED';
            $alloc = round(max(0.0, (float)($c['allocated_capital'] ?? 0.0)), 2);
            $val = $isActive ? $this->extractClientValuation($c) : 0.0;
            $tel = is_array($c['telemetry'] ?? null) ? $c['telemetry'] : [];
            $stats = is_array($tel['stats'] ?? null) ? $tel['stats'] : [];

            $realPnl = isset($tel['realized_pnl']) && is_numeric($tel['realized_pnl']) ? round((float)$tel['realized_pnl'], 2) : 0.0;
            $fltPnl = isset($tel['floating_pnl']) && is_numeric($tel['floating_pnl']) ? round((float)$tel['floating_pnl'], 2) : 0.0;
            $netPnl = isset($tel['net_pnl']) && is_numeric($tel['net_pnl']) ? round((float)$tel['net_pnl'], 2) : round($realPnl + $fltPnl, 2);
            $trades = (int)($stats['total_trades'] ?? 0);
            $wins = (int)($stats['wins'] ?? 0);
            $wr = isset($stats['win_rate_pct']) && is_numeric($stats['win_rate_pct'])
                ? round((float)$stats['win_rate_pct'], 1)
                : ($trades > 0 ? round(($wins / $trades) * 100.0, 1) : 0.0);

            if ($isActive) {
                $algoAllocated += $alloc;
                $algoUsedValuation += $val;
            }
            $algoRealizedPnl += $realPnl;
            $algoFloatingPnl += $fltPnl;
            $algoNetPnl += $netPnl;
            $algoTotalTrades += $trades;
            $algoWins += $wins;

            $eqCurve = is_array($tel['equity_curve'] ?? null) ? $tel['equity_curve'] : [];
            foreach ($eqCurve as $pt) {
                if (is_array($pt)) {
                    $algoEquityPoints[] = $pt;
                }
            }
            $recentAlgoTrades = is_array($tel['recent_trades'] ?? null) ? $tel['recent_trades'] : [];
            foreach ($recentAlgoTrades as $rt) {
                if (!is_array($rt)) {
                    continue;
                }
                $ts = strtotime((string)($rt['closed_at'] ?? $rt['time'] ?? ''));
                if ($ts !== false && isset($rt['pnl'])) {
                    $rawTradeEvents[] = [
                        'ts' => $ts,
                        'pnl' => (float)$rt['pnl'],
                        'source' => 'ALGO',
                    ];
                }
            }

            $algoBreakdown[] = [
                'id' => (int)($c['id'] ?? 0),
                'name' => (string)($c['name'] ?? ''),
                'symbol' => (string)($c['symbol'] ?? ''),
                'timeframe' => (string)($c['timeframe'] ?? ''),
                'status' => $status,
                'allocated_capital' => $alloc,
                'valuation' => $val,
                'realized_pnl' => $realPnl,
                'floating_pnl' => $fltPnl,
                'net_pnl' => $netPnl,
                'total_trades' => $trades,
                'wins' => $wins,
                'win_rate_pct' => $wr,
            ];
        }

        // Manual Trade Desk Aggregation
        $manualSnap = $this->db->getManualDeskSnapshot();
        $mSum = is_array($manualSnap['desk_summary'] ?? null) ? $manualSnap['desk_summary'] : [];
        $manualAllocated = isset($mSum['allocated_capital']) && is_numeric($mSum['allocated_capital'])
            ? round(max(0.0, (float)$mSum['allocated_capital']), 2) : 0.0;
        $manualValEq = isset($mSum['valuation_equity']) && is_numeric($mSum['valuation_equity'])
            ? round(max(0.0, (float)$mSum['valuation_equity']), 2) : $manualAllocated;
        $manualRealized = isset($mSum['realized_pnl']) && is_numeric($mSum['realized_pnl'])
            ? round((float)$mSum['realized_pnl'], 2) : 0.0;
        $manualFloating = isset($mSum['floating_pnl']) && is_numeric($mSum['floating_pnl'])
            ? round((float)$mSum['floating_pnl'], 2) : 0.0;
        $manualNet = round($manualRealized + $manualFloating, 2);
        $manualTier = (string)($mSum['current_tier'] ?? '—');

        $mTrades = is_array($mSum['recent_trades'] ?? null) ? $mSum['recent_trades'] : [];
        $manualTotalTrades = count($mTrades);
        $manualWins = 0;
        foreach ($mTrades as $t) {
            if (!is_array($t)) {
                continue;
            }
            $p = (float)($t['pnl'] ?? 0.0);
            if ($p > 0) {
                $manualWins++;
            }
            $ts = strtotime((string)($t['closed_at'] ?? ''));
            if ($ts !== false) {
                $rawTradeEvents[] = [
                    'ts' => $ts,
                    'pnl' => $p,
                    'source' => 'MANUAL',
                ];
            }
        }
        $manualWinRate = $manualTotalTrades > 0 ? round(($manualWins / $manualTotalTrades) * 100.0, 1) : 0.0;
        if (isset($mSum['daily_safeguard']['win_rate_pct']) && $manualTotalTrades === 0 && is_numeric($mSum['daily_safeguard']['win_rate_pct'])) {
            $manualWinRate = round((float)$mSum['daily_safeguard']['win_rate_pct'], 1);
        }

        // Budgets Summary
        $algoBudget = round((float)($deptBudgets['algo'] ?? 0.0), 2);
        $manualBudget = round((float)($deptBudgets['manual'] ?? 0.0), 2);
        $invBudget = round((float)($deptBudgets['investment'] ?? 0.0), 2);
        $hedgeBudget = round((float)($deptBudgets['hedge'] ?? 0.0), 2);
        $totalBudgeted = round($algoBudget + $manualBudget + $invBudget + $hedgeBudget, 2);
        $unbudgetedFreePool = round(max(0.0, $mt5Balance - $totalBudgeted), 2);

        $algoAllocated = round($algoAllocated, 2);
        $algoUsedValuation = round($algoUsedValuation, 2);
        $algoRemaining = round(max(0.0, $algoBudget - $algoUsedValuation), 2);
        $algoRealizedPnl = round($algoRealizedPnl, 2);
        $algoFloatingPnl = round($algoFloatingPnl, 2);
        $algoNetPnl = round($algoNetPnl, 2);
        $combinedNetPnl = round($algoNetPnl + $manualNet, 2);

        // Payouts, Deposits & Reinvest Ledger
        $ledgerTotals = $this->db->getCapitalLedgerTotals();
        $entries = $this->db->listCapitalLedger(50);
        $totalDeposited = (float)$ledgerTotals['total_deposited'];
        $totalPayouts = (float)$ledgerTotals['total_payouts'];
        $totalReinvested = (float)$ledgerTotals['total_reinvested'];
        $netPrincipal = (float)$ledgerTotals['net_principal'];
        $hasLedgerActivity = ((int)$ledgerTotals['entry_count']) > 0;
        $trueGrowth = ($hasLedgerActivity && $totalDeposited > 0)
            ? round($mt5Equity + $totalPayouts - $totalDeposited, 2)
            : $combinedNetPnl;

        $baseCapital = $totalDeposited > 0 ? $totalDeposited : max(1.0, $totalBudgeted, $mt5Balance);
        $combinedReturnPct = $baseCapital > 0 ? round(($combinedNetPnl / $baseCapital) * 100.0, 2) : 0.0;
        $trueGrowthPct = $baseCapital > 0 ? round(($trueGrowth / $baseCapital) * 100.0, 2) : 0.0;
        $combinedTrades = $algoTotalTrades + $manualTotalTrades;
        $combinedWins = $algoWins + $manualWins;
        $combinedWinRate = $combinedTrades > 0 ? round(($combinedWins / $combinedTrades) * 100.0, 1) : 0.0;

        // Build chronological growth_series from closed trades + ledger entries
        $growthSeries = [];
        usort($rawTradeEvents, static fn($a, $b) => $a['ts'] <=> $b['ts']);
        $cumPnl = 0.0;
        $seenTimes = [];
        foreach ($rawTradeEvents as $ev) {
            $cumPnl += (float)$ev['pnl'];
            $t = (int)$ev['ts'];
            while (isset($seenTimes[$t])) {
                $t++;
            }
            $seenTimes[$t] = true;
            $growthSeries[] = [
                'time' => $t,
                'value' => round($cumPnl, 2),
                'label' => $ev['source'],
            ];
        }
        if (empty($growthSeries)) {
            $nowT = time();
            $growthSeries[] = ['time' => $nowT - 3600, 'value' => 0.0, 'label' => 'START'];
            $growthSeries[] = ['time' => $nowT, 'value' => round($combinedNetPnl, 2), 'label' => 'LIVE'];
        } else {
            $lastT = $growthSeries[count($growthSeries) - 1]['time'];
            $nowT = max($lastT + 1, time());
            $growthSeries[] = [
                'time' => $nowT,
                'value' => round($combinedNetPnl, 2),
                'label' => 'LIVE',
            ];
        }

        json_response(true, [
            'mt5_balance_usd' => $mt5Balance,
            'mt5_equity_usd' => $mt5Equity,
            'mt5_margin' => $mt5['margin'],
            'mt5_margin_free' => $mt5['margin_free'],
            'account_mode' => $mt5['mode'],
            'budgets' => [
                'algo' => $algoBudget,
                'manual' => $manualBudget,
                'investment' => $invBudget,
                'hedge' => $hedgeBudget,
                'total_budgeted' => $totalBudgeted,
                'unbudgeted_free_pool' => $unbudgetedFreePool,
            ],
            'algo' => [
                'budget' => $algoBudget,
                'used_valuation' => $algoUsedValuation,
                'allocated_capital' => $algoAllocated,
                'remaining' => $algoRemaining,
                'net_pnl' => $algoNetPnl,
                'realized_pnl' => $algoRealizedPnl,
                'floating_pnl' => $algoFloatingPnl,
                'total_trades' => $algoTotalTrades,
                'wins' => $algoWins,
                'win_rate_pct' => $algoTotalTrades > 0 ? round(($algoWins / $algoTotalTrades) * 100.0, 1) : 0.0,
                'return_pct' => $algoBudget > 0 ? round(($algoNetPnl / $algoBudget) * 100.0, 2) : 0.0,
                'clients_breakdown' => $algoBreakdown,
                'equity_points' => $algoEquityPoints,
            ],
            'manual' => [
                'budget' => $manualBudget,
                'allocated_capital' => $manualAllocated,
                'valuation_equity' => $manualValEq,
                'net_pnl' => $manualNet,
                'realized_pnl' => $manualRealized,
                'floating_pnl' => $manualFloating,
                'total_trades' => $manualTotalTrades,
                'wins' => $manualWins,
                'win_rate_pct' => $manualWinRate,
                'return_pct' => $manualBudget > 0 ? round(($manualNet / $manualBudget) * 100.0, 2) : 0.0,
                'current_tier' => $manualTier,
                'recent_trades' => array_slice($mTrades, 0, 20),
            ],
            'investment' => [
                'budget' => $invBudget,
                'used' => 0.0,
                'remaining' => $invBudget,
            ],
            'hedge' => [
                'budget' => $hedgeBudget,
                'used' => 0.0,
                'remaining' => $hedgeBudget,
            ],
            'analytics' => [
                'combined_net_pnl' => $combinedNetPnl,
                'combined_return_pct' => $combinedReturnPct,
                'combined_trades' => $combinedTrades,
                'combined_win_rate_pct' => $combinedWinRate,
                'true_account_growth_usd' => $trueGrowth,
                'true_growth_pct' => $trueGrowthPct,
                'growth_series' => $growthSeries,
            ],
            'ledger_summary' => [
                'total_deposited' => $totalDeposited,
                'total_payouts' => $totalPayouts,
                'total_reinvested' => $totalReinvested,
                'net_principal' => $netPrincipal,
                'true_account_growth_usd' => $trueGrowth,
                'has_ledger_entries' => $hasLedgerActivity,
                'entry_count' => (int)$ledgerTotals['entry_count'],
            ],
            'entries' => $entries,
        ], 'Capital overview retrieved');
    }

    public function saveBudgets(array $body): void
    {
        $mt5 = $this->readMt5AccountDetails();
        $mt5Balance = $mt5['balance'];

        $algo = isset($body['algo']) && is_numeric($body['algo']) ? round((float)$body['algo'], 2) : null;
        $manual = isset($body['manual']) && is_numeric($body['manual']) ? round((float)$body['manual'], 2) : null;
        $investment = isset($body['investment']) && is_numeric($body['investment']) ? round((float)$body['investment'], 2) : 0.0;
        $hedge = isset($body['hedge']) && is_numeric($body['hedge']) ? round((float)$body['hedge'], 2) : 0.0;

        if ($algo === null || $manual === null || $algo < 0 || $manual < 0 || $investment < 0 || $hedge < 0) {
            json_response(false, null, 'All department budgets must be valid non-negative numbers', 400);
        }

        $algoUsed = 0.0;
        foreach ($this->db->listAlgoClients() as $c) {
            if (strtoupper((string)($c['status'] ?? 'STOPPED')) !== 'STOPPED') {
                $algoUsed += $this->extractClientValuation($c);
            }
        }
        $algoUsed = round($algoUsed, 2);
        if (($algo + 0.01) < $algoUsed) {
            json_response(
                false,
                ['algo_used_valuation' => $algoUsed],
                "Algo Budget ($" . number_format($algo, 2) . ") cannot be lower than active Algo valuation ($" . number_format($algoUsed, 2) . ")",
                400
            );
        }

        $totalBudgeted = round($algo + $manual + $investment + $hedge, 2);
        if ($mt5Balance > 0 && $totalBudgeted > ($mt5Balance + 0.01)) {
            json_response(
                false,
                ['total_budgeted' => $totalBudgeted, 'mt5_balance_usd' => $mt5Balance],
                "Total Department Budgets ($" . number_format($totalBudgeted, 2) . ") exceed Live MT5 Balance ($" . number_format($mt5Balance, 2) . ")",
                400
            );
        }

        $newBudgets = [
            'algo' => $algo,
            'manual' => $manual,
            'investment' => $investment,
            'hedge' => $hedge,
        ];
        $this->db->saveDepartmentBudgets($newBudgets);

        $manualSnap = $this->db->getManualDeskSnapshot();
        $curManualAlloc = (float)($manualSnap['desk_summary']['allocated_capital'] ?? 0.0);
        $manualSyncCmd = null;
        if ($manual > 0 && abs($manual - $curManualAlloc) > 0.01) {
            $manualSyncCmd = $this->db->enqueueManualCommand('CONFIGURE_DESK', ['allocated_capital' => $manual]);
        }

        json_response(true, [
            'budgets' => $newBudgets,
            'total_budgeted' => $totalBudgeted,
            'unbudgeted_free_pool' => round(max(0.0, $mt5Balance - $totalBudgeted), 2),
            'manual_sync_command' => $manualSyncCmd,
        ], 'Department budgets saved');
    }

    public function addLedgerEntry(array $body): void
    {
        $entryType = strtoupper(trim((string)($body['entry_type'] ?? '')));
        if (!in_array($entryType, ['PAYOUT', 'DEPOSIT', 'REINVEST', 'PROFIT_SPLIT'], true)) {
            json_response(false, null, 'entry_type must be PAYOUT, DEPOSIT, REINVEST, or PROFIT_SPLIT', 400);
        }

        $method = trim((string)($body['method'] ?? ''));
        $note = trim((string)($body['note'] ?? ''));
        $recordedAt = trim((string)($body['recorded_at'] ?? ''));
        if ($recordedAt === '') {
            $recordedAt = gmdate('c');
        } else {
            $ts = strtotime($recordedAt);
            if ($ts === false) {
                json_response(false, null, 'Invalid recorded_at date/time format', 400);
            }
            $recordedAt = gmdate('c', $ts);
        }

        $payoutAmount = 0.0;
        $reinvestAmount = 0.0;
        $targetDept = strtolower(trim((string)($body['reinvest_target'] ?? $body['target_department'] ?? '')));
        $allowedTargets = ['algo', 'manual', 'investment', 'hedge'];

        if ($entryType === 'PROFIT_SPLIT') {
            $totalProfit = isset($body['total_profit']) && is_numeric($body['total_profit'])
                ? round((float)$body['total_profit'], 2)
                : (isset($body['amount_usd']) && is_numeric($body['amount_usd']) ? round((float)$body['amount_usd'], 2) : 0.0);
            if ($totalProfit <= 0) {
                json_response(false, null, 'total_profit must be a positive number', 400);
            }
            $payoutPct = isset($body['payout_pct']) && is_numeric($body['payout_pct'])
                ? max(0.0, min(100.0, (float)$body['payout_pct']))
                : 50.0;
            $payoutAmount = round($totalProfit * ($payoutPct / 100.0), 2);
            $reinvestAmount = round(max(0.0, $totalProfit - $payoutAmount), 2);
            $amountUsd = $totalProfit;
            if ($reinvestAmount > 0 && !in_array($targetDept, $allowedTargets, true)) {
                json_response(false, null, 'reinvest_target must be algo, manual, investment, or hedge', 400);
            }
        } elseif ($entryType === 'REINVEST') {
            if (!isset($body['amount_usd']) || !is_numeric($body['amount_usd']) || (float)$body['amount_usd'] <= 0) {
                json_response(false, null, 'amount_usd must be a positive number', 400);
            }
            $amountUsd = round((float)$body['amount_usd'], 2);
            $reinvestAmount = $amountUsd;
            if (!in_array($targetDept, $allowedTargets, true)) {
                json_response(false, null, 'reinvest_target must be algo, manual, investment, or hedge', 400);
            }
        } else {
            if (!isset($body['amount_usd']) || !is_numeric($body['amount_usd']) || (float)$body['amount_usd'] <= 0) {
                json_response(false, null, 'amount_usd must be a positive number', 400);
            }
            $amountUsd = round((float)$body['amount_usd'], 2);
            if ($entryType === 'PAYOUT') {
                $payoutAmount = $amountUsd;
            }
        }

        // Auto-apply reinvest_amount to target department budget (validating <= MT5 Balance)
        $updatedBudgets = null;
        if ($reinvestAmount > 0 && in_array($targetDept, $allowedTargets, true)) {
            $mt5 = $this->readMt5AccountDetails();
            $mt5Balance = $mt5['balance'];
            $budgets = $this->db->getDepartmentBudgets();
            $budgets[$targetDept] = round((float)$budgets[$targetDept] + $reinvestAmount, 2);
            $newTotal = round($budgets['algo'] + $budgets['manual'] + $budgets['investment'] + $budgets['hedge'], 2);
            if ($mt5Balance > 0 && $newTotal > ($mt5Balance + 0.01)) {
                json_response(
                    false,
                    ['new_total_budgeted' => $newTotal, 'mt5_balance_usd' => $mt5Balance],
                    "Reinvest of $" . number_format($reinvestAmount, 2) . " to {$targetDept} would push total budgets ($" . number_format($newTotal, 2) . ") above Live MT5 Balance ($" . number_format($mt5Balance, 2) . ")",
                    400
                );
            }
            $this->db->saveDepartmentBudgets($budgets);
            $updatedBudgets = $budgets;
            if ($targetDept === 'manual') {
                $this->db->enqueueManualCommand('CONFIGURE_DESK', ['allocated_capital' => $budgets['manual']]);
            }
        }

        $entry = $this->db->addCapitalLedgerEntry(
            $entryType,
            $amountUsd,
            $method,
            $note,
            $recordedAt,
            $payoutAmount,
            $reinvestAmount,
            $targetDept
        );

        json_response(true, [
            'entry' => $entry,
            'budgets' => $updatedBudgets,
        ], "{$entryType} of $" . number_format($amountUsd, 2) . ' recorded');
    }

    public function deleteLedgerEntry(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid ledger entry id required', 400);
        }
        $deleted = $this->db->deleteCapitalLedgerEntry($id);
        if (!$deleted) {
            json_response(false, null, "Ledger entry #{$id} not found", 404);
        }
        json_response(true, ['id' => $id, 'deleted' => true], "Deleted ledger entry #{$id}");
    }
}
