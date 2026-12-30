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

        $isCent = !empty($acc['is_cent']) || in_array(strtoupper((string)($acc['currency'] ?? '')), ['USC', 'CENT', 'EUC', 'GBC', 'USX'], true);
        $centDiv = $isCent ? 100.0 : 1.0;
        if (isset($acc['margin_usd']) && is_numeric($acc['margin_usd'])) {
            $mt5Margin = round((float)$acc['margin_usd'], 2);
        } elseif (isset($acc['margin']) && is_numeric($acc['margin'])) {
            $mt5Margin = round((float)$acc['margin'] / $centDiv, 2);
        } else {
            $mt5Margin = 0.0;
        }
        if (isset($acc['margin_free_usd']) && is_numeric($acc['margin_free_usd'])) {
            $mt5MarginFree = round((float)$acc['margin_free_usd'], 2);
        } elseif (!$isCent && isset($acc['margin_free']) && is_numeric($acc['margin_free'])) {
            $mt5MarginFree = round((float)$acc['margin_free'], 2);
        } else {
            $mt5MarginFree = round(max(0.0, $mt5Equity - $mt5Margin), 2);
        }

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

    /**
     * Count all currently open positions across MT5 snapshot, Manual desk, and Algo clients.
     */
    private function countTotalOpenPositions(?array $algoClients = null, ?array $mSum = null): int
    {
        $snapRow = $this->db->getSnapshot();
        $livePositions = !empty($snapRow['positions_json']) ? json_decode((string)$snapRow['positions_json'], true) : [];
        $liveCount = is_array($livePositions) ? count($livePositions) : 0;

        $mSum = $mSum ?? ($this->db->getManualDeskSnapshot()['desk_summary'] ?? []);
        $manualCount = is_array($mSum['open_positions'] ?? null) ? count($mSum['open_positions']) : 0;

        $algoCount = 0;
        $algoClients = $algoClients ?? $this->db->listAlgoClients();
        foreach ($algoClients as $ac) {
            $tel = is_array($ac['telemetry'] ?? null) ? $ac['telemetry'] : [];
            $algoCount += is_array($tel['open_positions'] ?? null) ? count($tel['open_positions']) : 0;
        }

        return max($liveCount, $manualCount + $algoCount);
    }

    /**
     * Resolve App Trading Capital ceiling from Fixed App Capital Setup (if enabled) or Live MT5 Balance.
     */
    private function resolveAppTradingCapital(float $mt5Balance, array $ledgerTotals, float $bucketHeldUsd): array
    {
        $cfg = $this->db->getAppCapitalSetup();
        $fixed = $cfg['fixed_app_capital_usd'];
        $isFixed = ($fixed !== null && $fixed > 0.0);
        $baseCap = $isFixed ? round($fixed, 2) : round($mt5Balance, 2);
        $bucketToReserve = round((float)($ledgerTotals['bucket_to_reserve'] ?? 0.0), 2);
        $effectiveCap = $isFixed
            ? round($baseCap + $bucketToReserve, 2)
            : round(max(0.0, $mt5Balance - $bucketHeldUsd), 2);

        return [
            'fixed_app_capital_usd' => $fixed,
            'is_fixed_active' => $isFixed,
            'base_app_capital_usd' => $baseCap,
            'bucket_to_reserve_usd' => $bucketToReserve,
            'effective_trading_capital_usd' => $effectiveCap,
            'mt5_reserve_unallocated_usd' => round(max(0.0, $mt5Balance - $effectiveCap), 2),
            'updated_at' => $cfg['updated_at'],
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
        $seenAlgoTickets = [];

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
            $recentAlgoTrades = is_array($tel['trades'] ?? null)
                ? $tel['trades']
                : (is_array($tel['recent_trades'] ?? null) ? $tel['recent_trades'] : []);
            foreach ($recentAlgoTrades as $rt) {
                if (!is_array($rt)) {
                    continue;
                }
                $tk = (int)($rt['deal_ticket'] ?? 0);
                if ($tk > 0) {
                    $seenAlgoTickets[$tk] = true;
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

        // Preserve realized PnL & trade events from deleted/archived Algo Clients so Capital PnL never loses history
        foreach ($this->db->listArchivedAlgoTrades() as $archTr) {
            $tk = (int)($archTr['deal_ticket'] ?? 0);
            if ($tk > 0 && isset($seenAlgoTickets[$tk])) {
                continue;
            }
            if ($tk > 0) {
                $seenAlgoTickets[$tk] = true;
            }
            $apnl = (float)($archTr['pnl'] ?? 0.0);
            $algoRealizedPnl += $apnl;
            $algoNetPnl += $apnl;
            $algoTotalTrades++;
            if ($apnl > 0) {
                $algoWins++;
            }
            $ts = strtotime((string)($archTr['closed_at'] ?? ''));
            if ($ts !== false) {
                $rawTradeEvents[] = [
                    'ts' => $ts,
                    'pnl' => $apnl,
                    'source' => 'ALGO',
                ];
            }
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
        $marginBudget = round((float)($deptBudgets['margin'] ?? 0.0), 2);
        $totalBudgeted = round($algoBudget + $manualBudget + $invBudget + $hedgeBudget + $marginBudget, 2);
        $unbudgetedFreePool = round(max(0.0, $mt5Balance - $totalBudgeted), 2);

        $marginUsed = round(max(0.0, (float)$mt5['margin']), 2);
        $marginRemaining = round(max(0.0, $marginBudget - $marginUsed), 2);
        $marginOver = round(max(0.0, $marginUsed - $marginBudget), 2);
        $marginUsedPct = $marginBudget > 0
            ? round(($marginUsed / $marginBudget) * 100.0, 1)
            : ($marginUsed > 0 ? 100.0 : 0.0);

        $algoAllocated = round($algoAllocated, 2);
        $algoUsedValuation = round($algoUsedValuation, 2);
        $algoRemaining = round(max(0.0, $algoBudget - $algoAllocated), 2);
        $algoRealizedPnl = round($algoRealizedPnl, 2);
        $algoFloatingPnl = round($algoFloatingPnl, 2);
        $algoNetPnl = round($algoNetPnl, 2);
        $combinedNetPnl = round($algoNetPnl + $manualNet, 2);

        // Payouts & Deposits Ledger (filtered by fresh-reset cutoff if active)
        $baselineCfg = $this->db->getAccountBaseline();
        $baselineBal = $baselineCfg['baseline_balance_usd'];
        $resetCutoffAt = $baselineCfg['reset_cutoff_at'];
        $resetCutoffTs = $resetCutoffAt ? (strtotime((string)$resetCutoffAt) ?: 0) : 0;

        if ($resetCutoffTs > 0) {
            $rawTradeEvents = array_values(array_filter($rawTradeEvents, static fn($ev) => ((int)($ev['ts'] ?? 0)) >= $resetCutoffTs));
            $manualRealized = 0.0;
            $manualTotalTrades = 0;
            $manualWins = 0;
            foreach ($rawTradeEvents as $ev) {
                if (($ev['source'] ?? '') === 'MANUAL') {
                    $p = (float)($ev['pnl'] ?? 0.0);
                    $manualRealized += $p;
                    $manualTotalTrades++;
                    if ($p > 0) {
                        $manualWins++;
                    }
                }
            }
            $manualRealized = round($manualRealized, 2);
            $manualNet = round($manualRealized + $manualFloating, 2);
            $manualWinRate = $manualTotalTrades > 0 ? round(($manualWins / $manualTotalTrades) * 100.0, 1) : 0.0;
        }
        $deskRealizedSinceCutoff = 0.0;
        foreach ($rawTradeEvents as $ev) {
            $deskRealizedSinceCutoff += (float)($ev['pnl'] ?? 0.0);
        }
        $deskRealizedSinceCutoff = round($deskRealizedSinceCutoff, 2);
        if ($resetCutoffTs > 0) {
            $combinedNetPnl = round($deskRealizedSinceCutoff + $algoFloatingPnl + $manualFloating, 2);
        }

        $ledgerTotals = $this->db->getCapitalLedgerTotals();
        $entries = $this->db->listCapitalLedger(50);
        if ($resetCutoffTs > 0) {
            $entries = array_values(array_filter($entries, static function ($le) use ($resetCutoffTs) {
                $ts = strtotime((string)($le['recorded_at'] ?? $le['created_at'] ?? ''));
                return $ts !== false && $ts >= $resetCutoffTs;
            }));
            $totalDeposited = 0.0;
            $totalPayouts = 0.0;
            foreach ($entries as $le) {
                $amt = round((float)($le['amount_usd'] ?? 0.0), 2);
                if (strtoupper((string)($le['entry_type'] ?? '')) === 'PAYOUT') $totalPayouts += $amt;
                elseif (strtoupper((string)($le['entry_type'] ?? '')) === 'DEPOSIT') $totalDeposited += $amt;
            }
            $totalDeposited = round($totalDeposited, 2);
            $totalPayouts = round($totalPayouts, 2);
            $netPrincipal = round($totalDeposited - $totalPayouts, 2);
            $hasLedgerActivity = count($entries) > 0;
        } else {
            $totalDeposited = (float)$ledgerTotals['total_deposited'];
            $totalPayouts = (float)$ledgerTotals['total_payouts'];
            $netPrincipal = (float)$ledgerTotals['net_principal'];
            $hasLedgerActivity = ((int)$ledgerTotals['entry_count']) > 0;
        }

        $alignedMt5Pnl = $baselineBal !== null
            ? round($mt5Equity + $totalPayouts - $totalDeposited - $baselineBal, 2)
            : null;
        $alignedRealizedPnl = $baselineBal !== null
            ? round($mt5Balance + $totalPayouts - $totalDeposited - $baselineBal, 2)
            : null;

        $trueGrowth = $alignedMt5Pnl !== null
            ? $alignedMt5Pnl
            : (($hasLedgerActivity && $totalDeposited > 0)
                ? round($mt5Equity + $totalPayouts - $totalDeposited, 2)
                : $combinedNetPnl);

        $baseCapital = $baselineBal !== null && $baselineBal > 0
            ? $baselineBal
            : ($totalDeposited > 0 ? $totalDeposited : max(1.0, $totalBudgeted, $mt5Balance));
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

        $invSnap = $this->db->getInvestmentSnapshot();
        $invPositions = is_array($invSnap['positions'] ?? null) ? $invSnap['positions'] : [];
        $invHedges = is_array($invSnap['hedges'] ?? null) ? $invSnap['hedges'] : [];
        $invStats = is_array($invSnap['tier_stats'] ?? null) ? $invSnap['tier_stats'] : [];
        $invHeldRisk = 0.0;
        $invFloating = 0.0;
        $invRealized = 0.0;
        $invLockedHdg = 0.0;
        foreach ($invPositions as $p) {
            if (!is_array($p)) continue;
            $invHeldRisk += (float)($p['allocated_risk_usd'] ?? $p['allocated_usd'] ?? 0.0);
            $invFloating += (float)($p['floating_pnl_usd'] ?? 0.0);
        }
        foreach ($invHedges as $h) {
            if (!is_array($h)) continue;
            $net = isset($h['net_locked_pnl_usd'])
                ? (float)$h['net_locked_pnl_usd']
                : (isset($h['locked_pnl_usd']) && abs((float)$h['locked_pnl_usd']) > 0
                    ? (float)$h['locked_pnl_usd']
                    : -abs((float)($h['locked_loss_usd'] ?? 0.0)));
            $invLockedHdg += $net;
        }
        foreach (['LONG_TERM', 'MID_TERM', 'SHORT_TERM'] as $tk) {
            if (is_array($invStats[$tk] ?? null)) {
                $invRealized += (float)($invStats[$tk]['realized_pnl_usd'] ?? 0.0);
            }
        }
        $invHeldRisk = round($invHeldRisk, 2);
        $invFloating = round($invFloating, 2);
        $invRealized = round($invRealized, 2);
        $invLockedHdg = round($invLockedHdg, 2);
        $invNetPnl = round($invRealized + $invFloating + $invLockedHdg, 2);
        $invLiveEq = round(max(0.0, $invBudget + $invNetPnl), 2);
        $invProfitBuf = round(max(0.0, $invFloating), 2);
        $invAvail = round(max(0.0, $invLiveEq - $invHeldRisk), 2);
        $invUsed = $invHeldRisk;

        $hedgeSnap = $this->db->getHedgeSnapshot();
        $hedgePositions = is_array($hedgeSnap['positions'] ?? null) ? $hedgeSnap['positions'] : [];
        $hedgeClosed = is_array($hedgeSnap['closed_trades'] ?? null) ? $hedgeSnap['closed_trades'] : [];
        $hedgeHeldRisk = 0.0;
        $hedgeFloating = 0.0;
        foreach ($hedgePositions as $hp) {
            if (!is_array($hp)) continue;
            $hedgeHeldRisk += (float)($hp['allocated_risk_usd'] ?? $hp['allocated_usd'] ?? 0.0);
            $hedgeFloating += (float)($hp['net_pnl_usd'] ?? 0.0);
        }
        $hedgeRealized = 0.0;
        foreach ($hedgeClosed as $hc) {
            if (!is_array($hc)) continue;
            $hpnl = (float)($hc['realized_pnl_usd'] ?? 0.0);
            $hedgeRealized += $hpnl;
            $ts = strtotime((string)($hc['closed_at'] ?? ''));
            if ($ts !== false) {
                $rawTradeEvents[] = [
                    'ts' => $ts,
                    'pnl' => $hpnl,
                    'source' => 'HEDGE',
                ];
            }
        }
        $invClosedTrades = is_array($invSnap['closed_trades'] ?? null) ? $invSnap['closed_trades'] : [];
        foreach ($invClosedTrades as $ic) {
            if (!is_array($ic)) continue;
            $ipnl = (float)($ic['realized_pnl_usd'] ?? 0.0);
            $ts = strtotime((string)($ic['closed_at'] ?? ''));
            if ($ts !== false) {
                $rawTradeEvents[] = [
                    'ts' => $ts,
                    'pnl' => $ipnl,
                    'source' => 'INVESTMENT',
                ];
            }
        }
        $propCfg = $this->db->getPropHypothesisSettings();
        $propDdPct = (float)($propCfg['dd_pct'] ?? 10.0);
        $appSetupPreview = $this->resolveAppTradingCapital($mt5Balance, $ledgerTotals, 0.0);
        $realCapitalForProp = $appSetupPreview['is_fixed_active']
            ? (float)$appSetupPreview['base_app_capital_usd']
            : (($baselineBal !== null && $baselineBal > 0) ? (float)$baselineBal : $mt5Balance);
        $virtualAccountSize = $propDdPct > 0 ? round($realCapitalForProp / ($propDdPct / 100.0), 2) : 0.0;
        $pnlTimeline = $this->buildTimeBasedPnl($rawTradeEvents, $entries, $algoFloatingPnl + $manualFloating + $invFloating + $hedgeFloating, $mt5Balance, $virtualAccountSize);
        $profitBucket = $this->computeProfitBucketSummary($algoRealizedPnl, $manualRealized, $pnlTimeline, $totalPayouts, $ledgerTotals, $alignedRealizedPnl);
        $bucketHeldUsd = round((float)$profitBucket['available_usd'] + (float)$profitBucket['pending_payouts'], 2);
        $appSetupInfo = $this->resolveAppTradingCapital($mt5Balance, $ledgerTotals, $bucketHeldUsd);
        $appSetupInfo['open_positions_count'] = $this->countTotalOpenPositions($clients, $mSum);
        $appSetupInfo['algo_clients_count'] = count($clients);
        $appSetupInfo['default_ratio'] = $this->db->getDefaultBudgetRatio();
        $unbudgetedFreePool = round(max(0.0, $appSetupInfo['effective_trading_capital_usd'] - $totalBudgeted), 2);
        $hedgeHeldRisk = round($hedgeHeldRisk, 2);
        $hedgeFloating = round($hedgeFloating, 2);
        $hedgeRealized = round($hedgeRealized, 2);
        $hedgeNetPnl = round($hedgeRealized + $hedgeFloating, 2);
        $hedgeLiveEq = round(max(0.0, $hedgeBudget + $hedgeNetPnl), 2);
        $hedgeProfitBuf = round(max(0.0, $hedgeFloating), 2);
        $hedgeAvail = round(max(0.0, $hedgeLiveEq - $hedgeHeldRisk), 2);
        $hedgeUsed = $hedgeHeldRisk;

        // Live Account Health Score, Margin & Risk Diagnostics
        $mt5Floating = round($mt5Equity - $mt5Balance, 2);
        $marginUsagePct = $mt5Equity > 0 ? round(($mt5['margin'] / $mt5Equity) * 100.0, 2) : 0.0;
        $marginLevelPct = $mt5['margin'] > 0 ? round(($mt5Equity / $mt5['margin']) * 100.0, 1) : null;
        $floatingDdPct = ($mt5Balance > 0 && $mt5Floating < 0) ? round((abs($mt5Floating) / $mt5Balance) * 100.0, 2) : 0.0;
        $overBudgetCap = $appSetupInfo['is_fixed_active'] ? (float)$appSetupInfo['effective_trading_capital_usd'] : $mt5Balance;
        $overBudgetUsd = round(max(0.0, $totalBudgeted - $overBudgetCap), 2);
        $totalActiveRiskUsd = round($algoUsedValuation + $invHeldRisk + $hedgeHeldRisk + max(0.0, $manualAllocated - max(0.0, $manualBudget - $manualAllocated)), 2);
        $totalHeldAcrossDesks = round($algoUsedValuation + $manualValEq + $invHeldRisk + $hedgeHeldRisk, 2);
        $totalExposurePct = $mt5Equity > 0 ? round(min(200.0, ($totalHeldAcrossDesks / $mt5Equity) * 100.0), 1) : 0.0;

        $healthScore = 100;
        $diagnostics = [];
        if ($marginUsagePct >= 60.0) {
            $healthScore -= 35;
            $diagnostics[] = ['level' => 'danger', 'title' => 'High Margin Usage', 'detail' => "Margin used is {$marginUsagePct}% of Equity. Consider reducing open lots."];
        } elseif ($marginUsagePct >= 30.0) {
            $healthScore -= 15;
            $diagnostics[] = ['level' => 'warn', 'title' => 'Elevated Margin Usage', 'detail' => "Margin used is {$marginUsagePct}% of Equity (Free: \${$mt5['margin_free']})."];
        } else {
            $diagnostics[] = ['level' => 'ok', 'title' => 'Healthy Margin Cushion', 'detail' => $marginLevelPct !== null ? "Margin Level {$marginLevelPct}% · Only {$marginUsagePct}% of Equity locked in margin." : "No active margin locked — 100% Free Margin available."];
        }

        if ($floatingDdPct >= 10.0) {
            $healthScore -= 30;
            $diagnostics[] = ['level' => 'danger', 'title' => 'Heavy Floating Drawdown', 'detail' => "Floating loss is -{$floatingDdPct}% (\${$mt5Floating}) vs Balance."];
        } elseif ($floatingDdPct >= 4.0) {
            $healthScore -= 12;
            $diagnostics[] = ['level' => 'warn', 'title' => 'Moderate Floating Drawdown', 'detail' => "Floating PnL is \${$mt5Floating} (-{$floatingDdPct}% vs Balance)."];
        } else {
            $diagnostics[] = ['level' => 'ok', 'title' => 'Equity Stability Strong', 'detail' => $mt5Floating >= 0 ? "Floating PnL is positive (+\${$mt5Floating}) above settled Balance." : "Floating drawdown contained at -{$floatingDdPct}%."];
        }

        if ($overBudgetUsd > 0.01) {
            $healthScore -= 18;
            $diagnostics[] = ['level' => 'warn', 'title' => 'Department Budgets Exceed MT5 Balance', 'detail' => "Budgets total \${$totalBudgeted} vs MT5 Balance \${$mt5Balance} (Over by \${$overBudgetUsd}). Adjust in Capital Allocation."];
        } else {
            $diagnostics[] = ['level' => 'ok', 'title' => 'Capital Allocation Balanced', 'detail' => "Total Budgets (\${$totalBudgeted}) fit safely within MT5 Balance (\${$mt5Balance}) with \${$unbudgetedFreePool} free reserve."];
        }

        if ($invLockedHdg < -0.01) {
            $lockedAbs = abs($invLockedHdg);
            $diagnostics[] = ['level' => 'warn', 'title' => 'Locked Investment Hedges Active', 'detail' => count($invHedges) . " hedged pair(s) carrying -\${$lockedAbs} net locked PnL (0 directional exposure)."];
        }

        if ($marginBudget > 0 && $marginOver > 0.01) {
            $healthScore -= 12;
            $diagnostics[] = ['level' => 'warn', 'title' => 'Current Margin Exceeds Margin Dept Budget', 'detail' => "MT5 Margin Used (\${$marginUsed}) exceeds Margin Dept allocation (\${$marginBudget}) by \${$marginOver}."];
        }

        $healthScore = max(0, min(100, (int)$healthScore));
        $healthGrade = $healthScore >= 85 ? 'EXCELLENT' : ($healthScore >= 65 ? 'HEALTHY' : ($healthScore >= 45 ? 'CAUTION' : 'AT RISK'));

        // Account Balance & Equity Trajectory Series for Health Graph
        $baseBalStart = round(max(0.0, $mt5Balance - $combinedNetPnl), 2);
        $accountEqCurve = [];
        foreach ($growthSeries as $gs) {
            $accountEqCurve[] = [
                'time' => (int)$gs['time'],
                'value' => round(max(0.0, $baseBalStart + (float)$gs['value']), 2),
                'balance' => $mt5Balance,
            ];
        }
        if (!empty($accountEqCurve)) {
            $accountEqCurve[count($accountEqCurve) - 1]['value'] = $mt5Equity;
        }

        $manualOpenCount = count(is_array($mSum['open_positions'] ?? null) ? $mSum['open_positions'] : []);
        $manualArmedCount = count(is_array($mSum['active_mss_triggers'] ?? null) ? $mSum['active_mss_triggers'] : []);
        $algoRunningCount = 0;
        foreach ($algoBreakdown as $ab) {
            if (($ab['status'] ?? '') === 'RUNNING') $algoRunningCount++;
        }

        $propNetPnlUsd = $alignedMt5Pnl !== null ? (float)$alignedMt5Pnl : (float)$combinedNetPnl;
        $propRealizedUsd = round($propNetPnlUsd - $mt5Floating, 2);
        $propPctOf = static function (float $usd, float $base): float {
            return $base > 0 ? round(($usd / $base) * 100.0, 2) : 0.0;
        };
        $propDdUsedUsd = round(max(0.0, -$propNetPnlUsd), 2);
        $propMaxDdUsedPct = $propPctOf($propDdUsedUsd, $virtualAccountSize);
        $propRemDdPct = round(max(0.0, $propDdPct - $propMaxDdUsedPct), 2);
        $propRemDdUsd = round(max(0.0, $realCapitalForProp - $propDdUsedUsd), 2);
        $propDeptRow = static function (float $budgetUsd, float $netPnlUsd) use ($virtualAccountSize, $realCapitalForProp, $propPctOf): array {
            return [
                'budget_usd' => round($budgetUsd, 2),
                'net_pnl_usd' => round($netPnlUsd, 2),
                'budget_virtual_pct' => $propPctOf($budgetUsd, $virtualAccountSize),
                'budget_real_pct' => $propPctOf($budgetUsd, $realCapitalForProp),
                'pnl_virtual_pct' => $propPctOf($netPnlUsd, $virtualAccountSize),
                'pnl_real_pct' => $propPctOf($netPnlUsd, $realCapitalForProp),
            ];
        };

        json_response(true, [
            'mt5_balance_usd' => $mt5Balance,
            'mt5_equity_usd' => $mt5Equity,
            'mt5_floating_pnl_usd' => $mt5Floating,
            'mt5_margin' => $mt5['margin'],
            'mt5_margin_free' => $mt5['margin_free'],
            'mt5_margin_level_pct' => $marginLevelPct,
            'account_mode' => $mt5['mode'],
            'health' => [
                'score' => $healthScore,
                'grade' => $healthGrade,
                'margin_usage_pct' => $marginUsagePct,
                'free_margin_pct' => $mt5Equity > 0 ? round(max(0.0, min(100.0, ($mt5['margin_free'] / $mt5Equity) * 100.0)), 1) : 100.0,
                'floating_dd_pct' => $floatingDdPct,
                'over_budget_usd' => $overBudgetUsd,
                'total_held_exposure_usd' => $totalHeldAcrossDesks,
                'total_exposure_pct' => $totalExposurePct,
                'diagnostics' => $diagnostics,
                'equity_curve' => $accountEqCurve,
                'desks' => [
                    'algo' => [
                        'budget' => $algoBudget,
                        'used' => $algoAllocated,
                        'live_equity' => $algoUsedValuation,
                        'net_pnl' => $algoNetPnl,
                        'active_label' => "{$algoRunningCount} Running",
                    ],
                    'manual' => [
                        'budget' => $manualBudget,
                        'used' => $manualValEq,
                        'live_equity' => $manualValEq,
                        'net_pnl' => $manualNet,
                        'active_label' => "{$manualOpenCount} Open · {$manualArmedCount} Armed",
                    ],
                    'investment' => [
                        'budget' => $invBudget,
                        'used' => $invHeldRisk,
                        'live_equity' => $invLiveEq,
                        'available_cap' => $invAvail,
                        'profit_buffer' => $invProfitBuf,
                        'net_pnl' => $invNetPnl,
                        'locked_hedge_pnl' => $invLockedHdg,
                        'active_label' => count($invPositions) . " Active · " . count($invHedges) . " Hedged",
                    ],
                    'hedge' => [
                        'budget' => $hedgeBudget,
                        'used' => $hedgeHeldRisk,
                        'live_equity' => $hedgeLiveEq,
                        'available_cap' => $hedgeAvail,
                        'profit_buffer' => $hedgeProfitBuf,
                        'net_pnl' => $hedgeNetPnl,
                        'active_label' => count($hedgePositions) . " Active Pairs",
                    ],
                    'margin' => [
                        'budget' => $marginBudget,
                        'used' => $marginUsed,
                        'live_equity' => $marginBudget,
                        'available_cap' => $marginRemaining,
                        'net_pnl' => 0.0,
                        'used_pct' => $marginUsedPct,
                        'over_usd' => $marginOver,
                        'active_label' => "{$marginUsedPct}% Used",
                    ],
                ],
            ],
            'budgets' => [
                'algo' => $algoBudget,
                'manual' => $manualBudget,
                'investment' => $invBudget,
                'hedge' => $hedgeBudget,
                'margin' => $marginBudget,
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
                'used' => $invUsed,
                'remaining' => round(max(0.0, $invBudget - $invUsed), 2),
            ],
            'hedge' => [
                'budget' => $hedgeBudget,
                'used' => $hedgeUsed,
                'remaining' => round(max(0.0, $hedgeBudget - $hedgeUsed), 2),
            ],
            'margin' => [
                'budget' => $marginBudget,
                'used' => $marginUsed,
                'remaining' => $marginRemaining,
                'used_pct' => $marginUsedPct,
                'over_usd' => $marginOver,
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
            'baseline' => [
                'balance_usd' => $baselineBal,
                'set_at' => $baselineCfg['baseline_set_at'],
                'reset_cutoff_at' => $resetCutoffAt,
                'aligned_mt5_pnl_usd' => $alignedMt5Pnl,
                'aligned_realized_pnl_usd' => $alignedRealizedPnl,
                'untracked_mt5_delta_usd' => $alignedRealizedPnl !== null
                    ? round($alignedRealizedPnl - $deskRealizedSinceCutoff, 2)
                    : 0.0,
            ],
            'pnl_timeline' => $pnlTimeline,
            'drawdown_control' => (function () use ($mt5Balance, $mt5Equity, $mt5Floating, $pnlTimeline, $clients, $mSum, $rawTradeEvents, $virtualAccountSize) {
                $cfg = $this->db->getDrawdownControlConfig();
                $dailyPct = (float)($cfg['daily_limit_pct'] ?? 5.0);
                $dLim = $virtualAccountSize > 0
                    ? round($virtualAccountSize * ($dailyPct / 100.0), 2)
                    : (float)$cfg['daily_limit_usd'];
                $cfg['daily_limit_usd'] = $dLim;
                $cfg['notional_account_size'] = $virtualAccountSize;
                $entry80 = round($dLim * 0.80, 2);
                $hedge90 = round($dLim * 0.90, 2);
                $bdtShift = time() + 10800; // 03:00 AM BDT == 21:00 UTC
                $dayStartUtc = gmmktime(0, 0, 0, (int)gmdate('n', $bdtShift), (int)gmdate('j', $bdtShift), (int)gmdate('Y', $bdtShift)) - 10800;
                $todayEvents = array_values(array_filter($rawTradeEvents, static function ($ev) use ($dayStartUtc) {
                    return is_array($ev) && isset($ev['ts']) && ((int)$ev['ts'] >= $dayStartUtc);
                }));
                usort($todayEvents, static function ($a, $b) {
                    return ((int)($a['ts'] ?? 0)) <=> ((int)($b['ts'] ?? 0));
                });
                $running = 0.0;
                $peak = 0.0;
                $todayAmGrossLoss = 0.0;
                foreach ($todayEvents as $ev) {
                    $pnl = (float)($ev['pnl'] ?? 0.0);
                    $src = strtolower((string)($ev['source'] ?? 'manual'));
                    $running += $pnl;
                    if ($running > $peak) {
                        $peak = $running;
                    }
                    if ($pnl < 0.0 && ($src === 'algo' || $src === 'manual')) {
                        $todayAmGrossLoss += abs($pnl);
                    }
                }
                $dailyNet = round($running + $mt5Floating, 2);
                $dailyLoss = round(max(0.0, $peak - $dailyNet), 2);
                $mOpenRisk = 0.0;
                $trackedTickets = [];
                foreach (($mSum['open_positions'] ?? []) as $mp) {
                    $mOpenRisk += max(0.0, (float)($mp['open_risk_usd'] ?? $mp['risk_usd'] ?? 0.0));
                    if (!empty($mp['ticket'])) $trackedTickets[(int)$mp['ticket']] = true;
                }
                $aOpenRisk = 0.0;
                foreach ($clients as $ac) {
                    $tel = is_array($ac['telemetry'] ?? null) ? $ac['telemetry'] : [];
                    $aOpenRisk += max(0.0, (float)($tel['open_risk_amount'] ?? 0.0));
                    foreach (($tel['open_positions'] ?? []) as $ap) {
                        if (!empty($ap['ticket'])) $trackedTickets[(int)$ap['ticket']] = true;
                    }
                }
                $snapRow = $this->db->getSnapshot();
                $livePositions = !empty($snapRow['positions_json']) ? json_decode((string)$snapRow['positions_json'], true) : [];
                $livePositions = is_array($livePositions) ? $livePositions : [];
                $untrackedCount = 0;
                $untrackedOpenRisk = 0.0;
                foreach ($livePositions as $lp) {
                    $tk = (int)($lp['ticket'] ?? 0);
                    $mg = (int)($lp['magic'] ?? 0);
                    $cm = strtoupper((string)($lp['comment'] ?? ''));
                    if ($mg === 830001 || $mg === 840001 || str_starts_with($cm, 'INV|') || str_starts_with($cm, 'HDG|')) {
                        continue;
                    }
                    if ($tk > 0 && empty($trackedTickets[$tk])) {
                        $untrackedCount++;
                        $untrackedOpenRisk += max(0.0, (float)($lp['risk_usd'] ?? 0.0));
                    }
                }
                $totalOpenSlRisk = round($mOpenRisk + $aOpenRisk + $untrackedOpenRisk, 2);
                $riskTaken = round($todayAmGrossLoss + $totalOpenSlRisk, 2);
                return [
                    'config' => $cfg,
                    'live_equity_usd' => round($mt5Equity, 2),
                    'live_floating_usd' => round($mt5Floating, 2),
                    'live_mt5_positions_count' => count($livePositions),
                    'untracked_positions_count' => $untrackedCount,
                    'today_realized_usd' => round($running, 2),
                    'universal_hit' => (!empty($cfg['universal_enabled']) && ($mt5Equity <= 0.0 || $mt5Balance <= 0.0)),
                    'daily_net_usd' => $dailyNet,
                    'daily_loss_usd' => $dailyLoss,
                    'today_am_realized_loss_usd' => round($todayAmGrossLoss, 2),
                    'open_sl_risk_usd' => $totalOpenSlRisk,
                    'algo_manual_risk_taken_usd' => $riskTaken,
                    'entry_80_usd' => $entry80,
                    'hedge_90_usd' => $hedge90,
                    'hit_80' => (!empty($cfg['daily_enabled']) && $dLim > 0 && $riskTaken >= $entry80),
                    'hit_90' => (!empty($cfg['daily_enabled']) && !empty($cfg['daily_hedge_90_enabled']) && $dLim > 0 && $dailyLoss >= $hedge90),
                ];
            })(),
            'prop_hypothesis' => [
                'enabled' => (bool)$propCfg['enabled'],
                'dd_pct' => $propDdPct,
                'min_withdraw_usd' => (float)($propCfg['min_withdraw_usd'] ?? 0.0),
                'real_capital_usd' => round($realCapitalForProp, 2),
                'virtual_account_size' => $virtualAccountSize,
                'virtual_equity' => round($virtualAccountSize + $propNetPnlUsd, 2),
                'realized_pnl_usd' => $propRealizedUsd,
                'floating_pnl_usd' => round($mt5Floating, 2),
                'net_pnl_usd' => round($propNetPnlUsd, 2),
                'realized_pnl_pct' => $propPctOf($propRealizedUsd, $virtualAccountSize),
                'floating_pnl_pct' => $propPctOf($mt5Floating, $virtualAccountSize),
                'net_pnl_pct' => $propPctOf($propNetPnlUsd, $virtualAccountSize),
                'real_roi_pct' => $propPctOf($propNetPnlUsd, $realCapitalForProp),
                'current_dd_usd' => $propDdUsedUsd,
                'current_dd_pct' => $propMaxDdUsedPct,
                'max_dd_used_pct' => $propMaxDdUsedPct,
                'remaining_dd_pct' => $propRemDdPct,
                'remaining_dd_usd' => $propRemDdUsd,
                'breached' => ($propDdPct > 0 && $propMaxDdUsedPct >= $propDdPct),
                'departments' => [
                    'algo' => $propDeptRow($algoBudget, $algoNetPnl),
                    'manual' => $propDeptRow($manualBudget, $manualNet),
                    'investment' => $propDeptRow($invBudget, $invNetPnl),
                    'hedge' => $propDeptRow($hedgeBudget, $hedgeNetPnl),
                    'margin' => $propDeptRow($marginBudget, 0.0),
                    'reserve' => $propDeptRow($unbudgetedFreePool, 0.0),
                ],
            ],
            'ledger_summary' => [
                'total_deposited' => $totalDeposited,
                'total_payouts' => $totalPayouts,
                'pending_payouts' => (float)($ledgerTotals['pending_payouts'] ?? 0.0),
                'bucket_to_reserve' => (float)($ledgerTotals['bucket_to_reserve'] ?? 0.0),
                'net_principal' => $netPrincipal,
                'true_account_growth_usd' => $trueGrowth,
                'has_ledger_entries' => $hasLedgerActivity,
                'entry_count' => (int)$ledgerTotals['entry_count'],
            ],
            'profit_bucket' => $profitBucket,
            'app_setup' => $appSetupInfo,
            'entries' => $entries,
        ], 'Capital overview retrieved');
    }

    public function setBaseline(array $body, ?array $admin = null): void
    {
        $mt5 = $this->readMt5AccountDetails();
        $mt5Balance = $mt5['balance'];
        $freshReset = !empty($body['fresh_reset']);

        $resetBudgets = null;
        if ($freshReset) {
            $pwd = (string)($body['password'] ?? '');
            if ($pwd === '') {
                json_response(false, null, 'Login password is required to run Start From Fresh', 400);
            }
            $adminRow = ($admin && !empty($admin['username'])) ? $this->db->findAdminByUsername((string)$admin['username']) : null;
            if (!$adminRow || !password_verify($pwd, (string)($adminRow['password_hash'] ?? ''))) {
                json_response(false, null, 'Incorrect login password — Start From Fresh cancelled', 403);
            }
            $algoCount = count($this->db->listAlgoClients());
            if ($algoCount > 0) {
                json_response(
                    false,
                    ['algo_clients_count' => $algoCount],
                    "Cannot reset while {$algoCount} Algo client(s) exist. Delete all Algo clients first.",
                    400
                );
            }
            $openCount = $this->countTotalOpenPositions();
            if ($openCount > 0) {
                json_response(
                    false,
                    ['open_positions_count' => $openCount],
                    "Cannot run Fresh Start Reset while {$openCount} position(s) are open. Close all open trades first.",
                    400
                );
            }
            $capForRatio = $mt5Balance;
            if (array_key_exists('fixed_app_capital_usd', $body)) {
                $rawCap = $body['fixed_app_capital_usd'];
                $fixedCap = ($rawCap !== null && $rawCap !== '' && is_numeric($rawCap) && (float)$rawCap > 0)
                    ? round((float)$rawCap, 2)
                    : null;
                if ($fixedCap !== null && $mt5Balance > 0.0 && $fixedCap > ($mt5Balance + 0.01)) {
                    json_response(
                        false,
                        ['fixed_app_capital_usd' => $fixedCap, 'mt5_balance_usd' => $mt5Balance],
                        "App Capital ($" . number_format($fixedCap, 2) . ") cannot exceed Live MT5 Balance ($" . number_format($mt5Balance, 2) . ")",
                        400
                    );
                }
                $this->db->saveAppCapitalSetup($fixedCap);
                if ($fixedCap !== null) {
                    $capForRatio = $fixedCap;
                }
            } else {
                $curSetup = $this->db->getAppCapitalSetup();
                if (!empty($curSetup['fixed_app_capital_usd'])) {
                    $capForRatio = (float)$curSetup['fixed_app_capital_usd'];
                }
            }

            $ratio = $this->db->getDefaultBudgetRatio();
            $resetBudgets = [
                'algo' => round($capForRatio * ($ratio['algo'] / 100.0), 2),
                'manual' => round($capForRatio * ($ratio['manual'] / 100.0), 2),
                'investment' => round($capForRatio * ($ratio['investment'] / 100.0), 2),
                'hedge' => round($capForRatio * ($ratio['hedge'] / 100.0), 2),
                'margin' => round($capForRatio * ($ratio['margin'] / 100.0), 2),
            ];
        }

        if (isset($body['baseline_balance_usd']) && is_numeric($body['baseline_balance_usd'])) {
            $bal = round((float)$body['baseline_balance_usd'], 2);
            if ($bal < 0) {
                json_response(false, null, 'Baseline balance must be >= 0', 400);
            }
        } else {
            $bal = $mt5Balance;
        }

        $saved = $this->db->saveAccountBaseline($bal, $freshReset, $resetBudgets);
        if ($freshReset && $resetBudgets !== null) {
            $this->db->enqueueManualCommand('CONFIGURE_DESK', [
                'allocated_capital' => $resetBudgets['manual'] > 0 ? $resetBudgets['manual'] : 1.0,
                'reset_cycle' => true,
                'reset_daily_safeguard' => true,
            ]);
            $this->db->enqueueInvestmentCommand('sync_budget', [
                'investment_budget_usd' => $resetBudgets['investment'],
                'fresh_reset' => true,
            ]);
            $this->db->enqueueHedgeCommand('sync_budget', [
                'hedge_budget_usd' => $resetBudgets['hedge'],
                'fresh_reset' => true,
            ]);

            // Sync dynamic Daily Drawdown dollar limit to match new Notional Account Size
            $propCfg = $this->db->getPropHypothesisSettings();
            $propDdPct = (float)($propCfg['dd_pct'] ?? 10.0);
            $newNotional = $propDdPct > 0 ? round($capForRatio / ($propDdPct / 100.0), 2) : 0.0;
            $dcCfg = $this->db->getDrawdownControlConfig();
            $dcPct = (float)($dcCfg['daily_limit_pct'] ?? 5.0);
            if ($newNotional > 0) {
                $dcCfg['daily_limit_usd'] = round($newNotional * ($dcPct / 100.0), 2);
                $this->db->saveDrawdownControlConfig($dcCfg);
            }
        }
        $msg = $freshReset
            ? "Fresh Start complete! App Capital budgets applied by default ratio (30/20/30/10/5 + 5% Free) and all PnL & history reset to $0.00"
            : "Account Starting Baseline set to $" . number_format($bal, 2);
        json_response(true, ['baseline' => $saved, 'budgets' => $resetBudgets], $msg);
    }

    public function saveDefaultRatio(array $body): void
    {
        $keys = ['algo', 'manual', 'investment', 'hedge', 'margin'];
        $clean = [];
        $sum = 0.0;
        foreach ($keys as $k) {
            if (!isset($body[$k]) || !is_numeric($body[$k])) {
                json_response(false, null, "Invalid percentage for {$k}", 400);
            }
            $val = round((float)$body[$k], 2);
            if ($val < 0.0 || $val > 100.0) {
                json_response(false, null, "{$k} percentage must be between 0% and 100%", 400);
            }
            $clean[$k] = $val;
            $sum += $val;
        }
        $sum = round($sum, 2);
        if ($sum > 100.0) {
            json_response(false, ['total_pct' => $sum], "Total allocated ratio ({$sum}%) cannot exceed 100%", 400);
        }
        $saved = $this->db->saveDefaultBudgetRatio($clean);
        $freePct = round(max(0.0, 100.0 - $sum), 2);
        json_response(true, ['default_ratio' => $saved, 'free_pct' => $freePct], "Default allocation ratio saved ({$sum}% allocated · {$freePct}% Free)");
    }

    public function saveAppSetup(array $body): void
    {
        $mt5 = $this->readMt5AccountDetails();
        $mt5Balance = $mt5['balance'];

        $rawCap = $body['fixed_app_capital_usd'] ?? null;
        $fixedCap = null;
        if ($rawCap !== null && $rawCap !== '' && is_numeric($rawCap)) {
            $val = round((float)$rawCap, 2);
            if ($val < 0.0) {
                json_response(false, null, 'Fixed App Capital must be >= $0', 400);
            }
            if ($val > 0.0) {
                if ($mt5Balance > 0.0 && $val > ($mt5Balance + 0.01)) {
                    json_response(
                        false,
                        ['fixed_app_capital_usd' => $val, 'mt5_balance_usd' => $mt5Balance],
                        "Fixed App Capital ($" . number_format($val, 2) . ") cannot exceed Live MT5 Balance ($" . number_format($mt5Balance, 2) . ")",
                        400
                    );
                }
                $fixedCap = $val;
            }
        }

        $savedCap = $this->db->saveAppCapitalSetup($fixedCap);

        $propSaved = null;
        if (array_key_exists('dd_pct', $body) || array_key_exists('enabled', $body) || array_key_exists('min_withdraw_usd', $body)) {
            $curProp = $this->db->getPropHypothesisSettings();
            $enabled = array_key_exists('enabled', $body) ? (bool)$body['enabled'] : (bool)$curProp['enabled'];
            $ddPct = isset($body['dd_pct']) && is_numeric($body['dd_pct']) ? (float)$body['dd_pct'] : (float)$curProp['dd_pct'];
            $minWd = isset($body['min_withdraw_usd']) && is_numeric($body['min_withdraw_usd']) ? (float)$body['min_withdraw_usd'] : (float)$curProp['min_withdraw_usd'];
            if ($ddPct < 1.0 || $ddPct > 100.0) {
                json_response(false, null, 'Max DD Limit % must be between 1% and 100%', 400);
            }
            if ($minWd < 0.0) {
                json_response(false, null, 'Min Withdraw Amount must be >= $0', 400);
            }
            $propSaved = $this->db->savePropHypothesisSettings($enabled, $ddPct, $minWd);
        }

        $msg = $fixedCap !== null
            ? "App Setup saved: Fixed App Capital locked at $" . number_format($fixedCap, 2)
            : "App Setup saved: Using full Live MT5 Balance ($" . number_format($mt5Balance, 2) . ")";
        json_response(true, [
            'app_setup' => $savedCap,
            'prop_hypothesis' => $propSaved,
        ], $msg);
    }

    public function savePropHypothesis(array $body): void
    {
        $enabled = array_key_exists('enabled', $body) ? (bool)$body['enabled'] : true;
        $ddPct = isset($body['dd_pct']) && is_numeric($body['dd_pct']) ? (float)$body['dd_pct'] : 10.0;
        $minWd = isset($body['min_withdraw_usd']) && is_numeric($body['min_withdraw_usd']) ? (float)$body['min_withdraw_usd'] : 0.0;
        if ($ddPct < 1.0 || $ddPct > 100.0) {
            json_response(false, null, 'Max DD Limit % must be between 1% and 100%', 400);
        }
        if ($minWd < 0.0) {
            json_response(false, null, 'Min Withdraw Amount must be >= $0', 400);
        }
        $saved = $this->db->savePropHypothesisSettings($enabled, $ddPct, $minWd);
        json_response(true, ['prop_hypothesis' => $saved], 'Capital scaling settings saved');
    }

    public function saveDrawdownControl(array $body): void
    {
        $mt5 = $this->readMt5AccountDetails();
        $appSetup = $this->db->getAppCapitalSetup();
        $propCfg = $this->db->getPropHypothesisSettings();
        $propDdPct = (float)($propCfg['dd_pct'] ?? 10.0);
        $riskBase = !empty($appSetup['fixed_app_capital_usd'])
            ? (float)$appSetup['fixed_app_capital_usd']
            : $mt5['balance'];
        $notionalSize = $propDdPct > 0 ? round($riskBase / ($propDdPct / 100.0), 2) : 0.0;

        if (isset($body['daily_limit_pct']) && is_numeric($body['daily_limit_pct'])) {
            $dPct = round((float)$body['daily_limit_pct'], 2);
            if ($dPct < 0.0 || $dPct > 100.0) {
                json_response(false, null, 'Daily drawdown % must be between 0% and 100%', 400);
            }
            $dLim = $notionalSize > 0
                ? round($notionalSize * ($dPct / 100.0), 2)
                : (isset($body['daily_limit_usd']) && is_numeric($body['daily_limit_usd']) ? round((float)$body['daily_limit_usd'], 2) : 100.0);
        } else {
            $dLim = isset($body['daily_limit_usd']) && is_numeric($body['daily_limit_usd']) ? (float)$body['daily_limit_usd'] : 100.0;
            if ($dLim < 0) {
                json_response(false, null, 'Daily drawdown limit must be >= $0', 400);
            }
            $dPct = $notionalSize > 0 ? round(($dLim / $notionalSize) * 100.0, 2) : 5.0;
        }

        $saved = $this->db->saveDrawdownControlConfig([
            'universal_enabled' => array_key_exists('universal_enabled', $body) ? !empty($body['universal_enabled']) : true,
            'daily_enabled' => array_key_exists('daily_enabled', $body) ? !empty($body['daily_enabled']) : true,
            'daily_limit_pct' => $dPct,
            'daily_limit_usd' => $dLim,
            'daily_hedge_90_enabled' => array_key_exists('daily_hedge_90_enabled', $body) ? !empty($body['daily_hedge_90_enabled']) : true,
        ]);
        json_response(true, ['drawdown_control_config' => $saved], 'Drawdown Control settings saved');
    }

    public function saveBudgets(array $body): void
    {
        $mt5 = $this->readMt5AccountDetails();
        $mt5Balance = $mt5['balance'];

        $algo = isset($body['algo']) && is_numeric($body['algo']) ? round((float)$body['algo'], 2) : null;
        $manual = isset($body['manual']) && is_numeric($body['manual']) ? round((float)$body['manual'], 2) : null;
        $investment = isset($body['investment']) && is_numeric($body['investment']) ? round((float)$body['investment'], 2) : 0.0;
        $hedge = isset($body['hedge']) && is_numeric($body['hedge']) ? round((float)$body['hedge'], 2) : 0.0;
        $margin = isset($body['margin']) && is_numeric($body['margin']) ? round((float)$body['margin'], 2) : 0.0;

        if ($algo === null || $manual === null || $algo < 0 || $manual < 0 || $investment < 0 || $hedge < 0 || $margin < 0) {
            json_response(false, null, 'All department budgets must be valid non-negative numbers', 400);
        }

        $algoAllocUsed = 0.0;
        foreach ($this->db->listAlgoClients() as $c) {
            if (strtoupper((string)($c['status'] ?? 'STOPPED')) !== 'STOPPED') {
                $algoAllocUsed += max(0.0, (float)($c['allocated_capital'] ?? 0.0));
            }
        }
        $algoAllocUsed = round($algoAllocUsed, 2);
        if (($algo + 0.01) < $algoAllocUsed) {
            json_response(
                false,
                ['algo_allocated_capital' => $algoAllocUsed],
                "Algo Budget ($" . number_format($algo, 2) . ") cannot be lower than active Algo allocated capital ($" . number_format($algoAllocUsed, 2) . ")",
                400
            );
        }

        $pbAvail = $this->getCurrentProfitBucketAvailable();
        $ledgerTotals = $this->db->getCapitalLedgerTotals();
        $bucketHeld = round($pbAvail + (float)($ledgerTotals['pending_payouts'] ?? 0.0), 2);
        $appSetupInfo = $this->resolveAppTradingCapital($mt5Balance, $ledgerTotals, $bucketHeld);
        $maxBudgetCeiling = $appSetupInfo['is_fixed_active']
            ? $appSetupInfo['effective_trading_capital_usd']
            : $mt5Balance;

        $totalBudgeted = round($algo + $manual + $investment + $hedge + $margin, 2);
        if ($totalBudgeted > ($maxBudgetCeiling + 0.01)) {
            $capLbl = $appSetupInfo['is_fixed_active'] ? 'App Trading Capital' : 'Live MT5 Balance';
            json_response(
                false,
                ['total_budgeted' => $totalBudgeted, 'max_ceiling_usd' => $maxBudgetCeiling, 'mt5_balance_usd' => $mt5Balance],
                "Total Department Budgets ($" . number_format($totalBudgeted, 2) . ") exceed {$capLbl} ($" . number_format($maxBudgetCeiling, 2) . ")",
                400
            );
        }

        $newBudgets = [
            'algo' => $algo,
            'manual' => $manual,
            'investment' => $investment,
            'hedge' => $hedge,
            'margin' => $margin,
        ];
        $this->db->saveDepartmentBudgets($newBudgets);

        $manualSnap = $this->db->getManualDeskSnapshot();
        $curManualAlloc = (float)($manualSnap['desk_summary']['allocated_capital'] ?? 0.0);
        $manualSyncCmd = null;
        if ($manual > 0 && abs($manual - $curManualAlloc) > 0.01) {
            $manualSyncCmd = $this->db->enqueueManualCommand('CONFIGURE_DESK', ['allocated_capital' => $manual]);
        }
        $this->db->enqueueInvestmentCommand('sync_budget', ['investment_budget_usd' => $investment]);
        $this->db->enqueueHedgeCommand('sync_budget', ['hedge_budget_usd' => $hedge]);

        json_response(true, [
            'budgets' => $newBudgets,
            'total_budgeted' => $totalBudgeted,
            'unbudgeted_free_pool' => round(max(0.0, $appSetupInfo['effective_trading_capital_usd'] - $totalBudgeted), 2),
            'manual_sync_command' => $manualSyncCmd,
        ], 'Department budgets saved');
    }

    public function addLedgerEntry(array $body): void
    {
        $entryType = strtoupper(trim((string)($body['entry_type'] ?? '')));
        if (!in_array($entryType, ['PAYOUT', 'DEPOSIT'], true)) {
            json_response(false, null, 'entry_type must be PAYOUT or DEPOSIT', 400);
        }

        if (!isset($body['amount_usd']) || !is_numeric($body['amount_usd']) || (float)$body['amount_usd'] <= 0) {
            json_response(false, null, 'amount_usd must be a positive number', 400);
        }
        $amountUsd = round((float)$body['amount_usd'], 2);
        if ($entryType === 'PAYOUT' && strtolower(trim((string)($body['source'] ?? ''))) === 'bucket') {
            $available = $this->getCurrentProfitBucketAvailable();
            if ($available <= 0.0) {
                json_response(false, null, 'Profit Bucket is empty ($0.00). No profit available to payout.', 400);
            }
            if ($amountUsd > ($available + 0.01)) {
                json_response(false, null, "Payout exceeds Profit Bucket balance (Available: $" . number_format($available, 2) . ')', 400);
            }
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

        $status = $entryType === 'PAYOUT' ? 'PENDING' : 'CONFIRMED';
        $entry = $this->db->addCapitalLedgerEntry($entryType, $amountUsd, $method, $note, $recordedAt, 0.0, 0.0, '', $status, 0.0);
        $msg = $entryType === 'PAYOUT'
            ? "Payout of $" . number_format($amountUsd, 2) . ' recorded as PENDING (click Accept to confirm)'
            : "{$entryType} of $" . number_format($amountUsd, 2) . ' recorded';
        json_response(true, ['entry' => $entry], $msg);
    }

    public function confirmLedgerPayout(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid ledger entry id required', 400);
        }
        $ok = $this->db->confirmCapitalLedgerEntry($id);
        if (!$ok) {
            json_response(false, null, "Ledger entry #{$id} not found", 404);
        }
        json_response(true, ['id' => $id, 'status' => 'CONFIRMED'], "Payout #{$id} accepted & confirmed");
    }

    private function computeProfitBucketSummary(
        float $algoRealizedPnl,
        float $manualRealized,
        array $pnlTimeline,
        float $totalPayouts,
        array $ledgerTotals,
        ?float $alignedRealizedPnl = null
    ): array {
        $hero = is_array($pnlTimeline['current_month_hero'] ?? null) ? $pnlTimeline['current_month_hero'] : [];
        $byDesk = is_array($hero['by_desk'] ?? null) ? $hero['by_desk'] : [];
        $heroAlgo = isset($byDesk['algo']) ? (float)$byDesk['algo'] : 0.0;
        $heroManual = isset($byDesk['manual']) ? (float)$byDesk['manual'] : 0.0;

        $algoVal = abs($algoRealizedPnl) > 0.001 ? $algoRealizedPnl : $heroAlgo;
        $manVal = abs($manualRealized) > 0.001 ? $manualRealized : $heroManual;
        $heroTotal = (float)($hero['realized_pnl'] ?? 0.0);
        $alignedVal = $alignedRealizedPnl !== null ? (float)$alignedRealizedPnl : 0.0;

        $algoP = round(max(0.0, $algoVal), 2);
        $manP = round(max(0.0, $manVal), 2);
        $gross = round(max(0.0, max($algoVal + $manVal, $heroTotal)), 2);
        $pending = round((float)($ledgerTotals['pending_payouts'] ?? 0.0), 2);
        $moved = round((float)($ledgerTotals['bucket_to_reserve'] ?? 0.0), 2);
        $avail = round(max(0.0, $gross - $totalPayouts - $pending - $moved), 2);

        return [
            'algo_profit' => $algoP,
            'manual_profit' => $manP,
            'gross_profit' => $gross,
            'confirmed_payouts' => round($totalPayouts, 2),
            'pending_payouts' => $pending,
            'moved_to_reserve' => $moved,
            'available_usd' => $avail,
        ];
    }

    private function getCurrentProfitBucketAvailable(): float
    {
        $clients = $this->db->listAlgoClients();
        $algoRealizedPnl = 0.0;
        $rawTradeEvents = [];
        $seenAlgoTickets = [];
        foreach ($clients as $c) {
            $tel = is_array($c['telemetry'] ?? null) ? $c['telemetry'] : [];
            $algoRealizedPnl += isset($tel['realized_pnl']) && is_numeric($tel['realized_pnl']) ? (float)$tel['realized_pnl'] : 0.0;
            foreach ((is_array($tel['trades'] ?? null) ? $tel['trades'] : []) as $tr) {
                $tkt = (int)($tr['deal_ticket'] ?? $tr['ticket'] ?? 0);
                if ($tkt > 0 && isset($seenAlgoTickets[$tkt])) continue;
                if ($tkt > 0) $seenAlgoTickets[$tkt] = true;
                $ts = strtotime((string)($tr['closed_at'] ?? $tr['opened_at'] ?? ''));
                if ($ts !== false) {
                    $rawTradeEvents[] = ['ts' => $ts, 'pnl' => (float)($tr['pnl'] ?? 0.0), 'source' => 'ALGO'];
                }
            }
        }
        foreach ($this->db->listArchivedAlgoTrades() as $archTr) {
            $tk = (int)($archTr['deal_ticket'] ?? 0);
            if ($tk > 0 && isset($seenAlgoTickets[$tk])) continue;
            if ($tk > 0) $seenAlgoTickets[$tk] = true;
            $apnl = (float)($archTr['pnl'] ?? 0.0);
            $algoRealizedPnl += $apnl;
            $ts = strtotime((string)($archTr['closed_at'] ?? ''));
            if ($ts !== false) {
                $rawTradeEvents[] = ['ts' => $ts, 'pnl' => $apnl, 'source' => 'ALGO'];
            }
        }
        $mSnap = $this->db->getManualDeskSnapshot();
        $mSum = is_array($mSnap['desk_summary'] ?? null) ? $mSnap['desk_summary'] : [];
        $manualRealized = (float)($mSum['realized_pnl'] ?? 0.0);
        foreach ((is_array($mSum['recent_trades'] ?? null) ? $mSum['recent_trades'] : []) as $tr) {
            if (!is_array($tr)) continue;
            $ts = strtotime((string)($tr['closed_at'] ?? ''));
            if ($ts !== false) {
                $rawTradeEvents[] = ['ts' => $ts, 'pnl' => (float)($tr['pnl'] ?? 0.0), 'source' => 'MANUAL'];
            }
        }
        $mt5 = $this->readMt5AccountDetails();
        $mt5Bal = (float)$mt5['balance'];
        $ledgerTotals = $this->db->getCapitalLedgerTotals();
        $entries = $this->db->listCapitalLedger(50);
        $baselineCfg = $this->db->getAccountBaseline();
        $baselineBal = $baselineCfg['baseline_balance_usd'] ?? null;
        $alignedReal = $baselineBal !== null
            ? round($mt5Bal + (float)$ledgerTotals['total_payouts'] - (float)$ledgerTotals['total_deposited'] - (float)$baselineBal, 2)
            : null;
        $pnlTimeline = $this->buildTimeBasedPnl($rawTradeEvents, $entries, 0.0, $mt5Bal);
        $pb = $this->computeProfitBucketSummary($algoRealizedPnl, $manualRealized, $pnlTimeline, (float)$ledgerTotals['total_payouts'], $ledgerTotals, $alignedReal);
        return (float)$pb['available_usd'];
    }

    public function moveBucketToReserve(array $body): void
    {
        if (!isset($body['amount_usd']) || !is_numeric($body['amount_usd']) || (float)$body['amount_usd'] <= 0) {
            json_response(false, null, 'amount_usd must be a positive number', 400);
        }
        $amountUsd = round((float)$body['amount_usd'], 2);
        if ($entryType === 'PAYOUT' && strtolower(trim((string)($body['source'] ?? ''))) === 'bucket') {
            $available = $this->getCurrentProfitBucketAvailable();
            if ($available <= 0.0) {
                json_response(false, null, 'Profit Bucket is empty ($0.00). No profit available to payout.', 400);
            }
            if ($amountUsd > ($available + 0.01)) {
                json_response(false, null, "Payout exceeds Profit Bucket balance (Available: $" . number_format($available, 2) . ')', 400);
            }
        }
        $available = $this->getCurrentProfitBucketAvailable();
        if ($available <= 0.0) {
            json_response(false, null, 'Profit Bucket is empty ($0.00). No profit available to move.', 400);
        }
        if ($amountUsd > ($available + 0.01)) {
            json_response(false, null, "Amount exceeds Profit Bucket balance (Available: $" . number_format($available, 2) . ')', 400);
        }
        $note = trim((string)($body['note'] ?? 'Moved from Profit Bucket to Free Reserve Pool'));
        $entry = $this->db->addCapitalLedgerEntry(
            'BUCKET_TO_RESERVE',
            $amountUsd,
            'Internal',
            $note,
            gmdate('c'),
            0.0,
            $amountUsd,
            'reserve',
            'CONFIRMED',
            0.0
        );
        json_response(true, ['entry' => $entry], "Moved $" . number_format($amountUsd, 2) . " from Profit Bucket to Free Reserve Pool");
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

    private function emptyPnlBucket(): array
    {
        return [
            'realized_pnl' => 0.0,
            'trades' => 0,
            'wins' => 0,
            'losses' => 0,
            'payouts_taken' => 0.0,
            'by_desk' => [
                'algo' => 0.0,
                'manual' => 0.0,
                'investment' => 0.0,
                'hedge' => 0.0,
            ],
        ];
    }

    private function finalizePnlBucket(array $b): array
    {
        $real = round((float)$b['realized_pnl'], 2);
        $pay = round((float)$b['payouts_taken'], 2);
        $tr = (int)$b['trades'];
        $w = (int)$b['wins'];
        $l = (int)$b['losses'];
        return [
            'realized_pnl' => $real,
            'trades' => $tr,
            'wins' => $w,
            'losses' => $l,
            'win_rate_pct' => $tr > 0 ? round(($w / $tr) * 100.0, 1) : 0.0,
            'payouts_taken' => $pay,
            'payout_eligible_usd' => round(max(0.0, $real - $pay), 2),
            'net_retained_usd' => round($real - $pay, 2),
            'by_desk' => [
                'algo' => round((float)$b['by_desk']['algo'], 2),
                'manual' => round((float)$b['by_desk']['manual'], 2),
                'investment' => round((float)$b['by_desk']['investment'], 2),
                'hedge' => round((float)$b['by_desk']['hedge'], 2),
            ],
        ];
    }

    private function buildTimeBasedPnl(array $tradeEvents, array $ledgerEntries, float $totalFloatingPnl, float $mt5Balance, float $virtualAccountSize = 0.0): array
    {
        $nowUnix = time();
        $bdtNow = $nowUnix + 21600;
        $curDayKey = gmdate('Y-m-d', $bdtNow);
        $curMonthKey = gmdate('Y-m', $bdtNow);
        $curYearKey = gmdate('Y', $bdtNow);
        $curWeekKey = gmdate('o-\WW', $bdtNow);
        $curYear = (int)$curYearKey;
        $curMonth = (int)gmdate('n', $bdtNow);
        $curDay = (int)gmdate('j', $bdtNow);
        $daysInMonth = (int)gmdate('t', $bdtNow);
        $firstDayDow = (int)gmdate('N', gmmktime(0, 0, 0, $curMonth, 1, $curYear)); // 1=Mon..7=Sun

        $dailyMap = [$curDayKey => $this->emptyPnlBucket()];
        $weeklyMap = [$curWeekKey => $this->emptyPnlBucket()];
        $monthlyMap = [$curMonthKey => $this->emptyPnlBucket()];
        $yearlyMap = [$curYearKey => $this->emptyPnlBucket()];

        $weekLabels = [];
        $makeWeekLabel = static function (int $bdtTs): string {
            $dow = (int)gmdate('N', $bdtTs); // 1=Mon..7=Sun
            $monTs = $bdtTs - (($dow - 1) * 86400);
            $sunTs = $monTs + (6 * 86400);
            return gmdate('d M', $monTs) . ' – ' . gmdate('d M', $sunTs);
        };
        $weekLabels[$curWeekKey] = $makeWeekLabel($bdtNow);

        $addTrade = function (array &$map, string $key, float $pnl, string $desk): void {
            if (!isset($map[$key])) {
                $map[$key] = $this->emptyPnlBucket();
            }
            $map[$key]['realized_pnl'] += $pnl;
            $map[$key]['trades'] += 1;
            if ($pnl > 0) $map[$key]['wins'] += 1;
            elseif ($pnl < 0) $map[$key]['losses'] += 1;
            if (isset($map[$key]['by_desk'][$desk])) {
                $map[$key]['by_desk'][$desk] += $pnl;
            }
        };

        foreach ($tradeEvents as $ev) {
            if (!is_array($ev) || !isset($ev['ts'])) continue;
            $bdtTs = ((int)$ev['ts']) + 21600;
            $pnl = (float)($ev['pnl'] ?? 0.0);
            $src = strtolower((string)($ev['source'] ?? 'manual'));
            $desk = in_array($src, ['algo', 'manual', 'investment', 'hedge'], true) ? $src : 'manual';

            $dk = gmdate('Y-m-d', $bdtTs);
            $wk = gmdate('o-\WW', $bdtTs);
            $mk = gmdate('Y-m', $bdtTs);
            $yk = gmdate('Y', $bdtTs);
            if (!isset($weekLabels[$wk])) {
                $weekLabels[$wk] = $makeWeekLabel($bdtTs);
            }
            $addTrade($dailyMap, $dk, $pnl, $desk);
            $addTrade($weeklyMap, $wk, $pnl, $desk);
            $addTrade($monthlyMap, $mk, $pnl, $desk);
            $addTrade($yearlyMap, $yk, $pnl, $desk);
        }

        // Attach Payouts from Capital Ledger by BDT month/year/week/day
        foreach ($ledgerEntries as $le) {
            if (!is_array($le)) continue;
            if (strtoupper((string)($le['entry_type'] ?? '')) !== 'PAYOUT') continue;
            $ts = strtotime((string)($le['recorded_at'] ?? ''));
            if ($ts === false) continue;
            $amt = round(max(0.0, (float)($le['amount_usd'] ?? 0.0)), 2);
            if ($amt <= 0) continue;
            $bdtTs = $ts + 21600;
            $dk = gmdate('Y-m-d', $bdtTs);
            $wk = gmdate('o-\WW', $bdtTs);
            $mk = gmdate('Y-m', $bdtTs);
            $yk = gmdate('Y', $bdtTs);
            if (!isset($weekLabels[$wk])) {
                $weekLabels[$wk] = $makeWeekLabel($bdtTs);
            }
            foreach ([[&$dailyMap, $dk], [&$weeklyMap, $wk], [&$monthlyMap, $mk], [&$yearlyMap, $yk]] as &$pair) {
                if (!isset($pair[0][$pair[1]])) {
                    $pair[0][$pair[1]] = $this->emptyPnlBucket();
                }
                $pair[0][$pair[1]]['payouts_taken'] += $amt;
            }
            unset($pair);
        }

        krsort($dailyMap);
        krsort($weeklyMap);
        krsort($monthlyMap);
        krsort($yearlyMap);

        $toPropPct = static function (float $usd) use ($virtualAccountSize): float {
            return $virtualAccountSize > 0 ? round(($usd / $virtualAccountSize) * 100.0, 2) : 0.0;
        };

        $dailyRows = [];
        foreach (array_slice($dailyMap, 0, 60, true) as $dk => $b) {
            $ts = strtotime($dk . ' 12:00:00 UTC') ?: $bdtNow;
            $finD = $this->finalizePnlBucket($b);
            $finD['prop_pnl_pct'] = $toPropPct((float)$finD['realized_pnl']);
            $dailyRows[] = array_merge(['key' => $dk, 'label' => gmdate('d M Y', $ts)], $finD);
        }

        $buildWeekDays = function (string $wk) use ($dailyMap, $curDayKey, $toPropPct): array {
            $days = [];
            $weekStart = '';
            $weekEnd = '';
            if (preg_match('/^(\d{4})-W(\d{2})$/', $wk, $m)) {
                $mon = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
                    ->setISODate((int)$m[1], (int)$m[2], 1)
                    ->setTime(0, 0, 0);
                for ($i = 0; $i < 7; $i++) {
                    $dt = $mon->modify("+{$i} days");
                    $dk = $dt->format('Y-m-d');
                    if ($i === 0) $weekStart = $dk;
                    if ($i === 6) $weekEnd = $dk;
                    $raw = $dailyMap[$dk] ?? null;
                    $fin = $raw ? $this->finalizePnlBucket($raw) : $this->finalizePnlBucket($this->emptyPnlBucket());
                    $pnl = (float)$fin['realized_pnl'];
                    $days[] = [
                        'day_name' => $dt->format('D'),
                        'day' => (int)$dt->format('j'),
                        'month_short' => $dt->format('M'),
                        'date' => $dk,
                        'is_today' => ($dk === $curDayKey),
                        'is_future' => ($dk > $curDayKey),
                        'pnl' => $pnl,
                        'prop_pnl_pct' => $toPropPct($pnl),
                        'trades' => $fin['trades'],
                        'wins' => $fin['wins'],
                        'losses' => $fin['losses'],
                        'win_rate_pct' => $fin['win_rate_pct'],
                    ];
                }
            }
            return [
                'week_start' => $weekStart,
                'week_end' => $weekEnd,
                'week_days' => $days,
            ];
        };

        $weeklyRows = [];
        $currentWeekDays = [];
        foreach (array_slice($weeklyMap, 0, 26, true) as $wk => $b) {
            $finW = $this->finalizePnlBucket($b);
            $finW['prop_pnl_pct'] = $toPropPct((float)$finW['realized_pnl']);
            $wInfo = $buildWeekDays((string)$wk);
            if ((string)$wk === $curWeekKey) {
                $currentWeekDays = $wInfo['week_days'];
            }
            $weeklyRows[] = array_merge([
                'key' => $wk,
                'label' => ($weekLabels[$wk] ?? $wk) . " ({$wk})",
                'week_range' => $weekLabels[$wk] ?? $wk,
                'week_start' => $wInfo['week_start'],
                'week_end' => $wInfo['week_end'],
                'is_current_week' => ((string)$wk === $curWeekKey),
                'week_days' => $wInfo['week_days'],
            ], $finW);
        }
        if (empty($currentWeekDays)) {
            $currentWeekDays = $buildWeekDays($curWeekKey)['week_days'];
        }

        // Group daily rows by month_key so each monthly statement carries its exact daily ledger
        $dailyByMonth = [];
        foreach ($dailyMap as $dk => $b) {
            $mkOfDay = substr((string)$dk, 0, 7);
            $tsD = strtotime($dk . ' 12:00:00 UTC') ?: $bdtNow;
            $dailyByMonth[$mkOfDay][] = array_merge(['key' => $dk, 'label' => gmdate('d M Y', $tsD)], $this->finalizePnlBucket($b));
        }

        // Load permanently archived monthly statements & auto-archive any completed prior months (mk < curMonthKey)
        $archivedStatements = $this->db->listMonthlyPnlStatements();
        foreach ($monthlyMap as $mk => $b) {
            if ($mk < $curMonthKey) {
                $finM = $this->finalizePnlBucket($b);
                $tsM = strtotime($mk . '-15 12:00:00 UTC') ?: $bdtNow;
                $mLabel = gmdate('F Y', $tsM);
                $existing = $archivedStatements[$mk] ?? null;
                $shouldSave = ($existing === null)
                    || ($finM['trades'] > (int)($existing['trades'] ?? 0))
                    || (abs($finM['payouts_taken'] - (float)($existing['payouts_taken'] ?? 0)) > 0.01);
                if ($shouldSave && ($finM['trades'] > 0 || $finM['payouts_taken'] > 0)) {
                    $toArchive = array_merge($finM, [
                        'month_key' => $mk,
                        'month_label' => $mLabel,
                        'daily_breakdown' => $dailyByMonth[$mk] ?? [],
                    ]);
                    $this->db->saveMonthlyPnlStatement($toArchive);
                    $archivedStatements[$mk] = array_merge($toArchive, [
                        'key' => $mk,
                        'label' => $mLabel,
                        'archived' => true,
                        'archived_at' => gmdate('c'),
                    ]);
                }
            }
        }

        // Merge current live month + permanently archived prior months (newest first)
        $mergedMonths = [];
        foreach ($archivedStatements as $mk => $archRow) {
            if ($mk < $curMonthKey) {
                $mergedMonths[$mk] = $archRow;
            }
        }
        foreach ($monthlyMap as $mk => $b) {
            if ($mk >= $curMonthKey || !isset($mergedMonths[$mk])) {
                $ts = strtotime($mk . '-15 12:00:00 UTC') ?: $bdtNow;
                $mergedMonths[$mk] = array_merge([
                    'key' => $mk,
                    'label' => gmdate('F Y', $ts),
                    'short_label' => gmdate('M Y', $ts),
                    'archived' => ($mk < $curMonthKey),
                    'daily_breakdown' => $dailyByMonth[$mk] ?? [],
                ], $this->finalizePnlBucket($b));
            }
        }
        krsort($mergedMonths);
        $monthlyRows = array_values(array_slice($mergedMonths, 0, 24, true));

        $yearlyRows = [];
        foreach ($yearlyMap as $yk => $b) {
            $yearlyRows[] = array_merge(['key' => $yk, 'label' => (string)$yk], $this->finalizePnlBucket($b));
        }

        $nextM = $curMonth === 12 ? 1 : $curMonth + 1;
        $nextY = $curMonth === 12 ? $curYear + 1 : $curYear;
        $nextResetUnix = gmmktime(0, 0, 0, $nextM, 1, $nextY) - 21600;
        $nextResetLabel = gmdate('01 M Y', $nextResetUnix + 21600) . ' · 12:00 AM BDT';

        // Build full 1..daysInMonth calendar grid for the current BDT month
        $calendarDays = [];
        $greenDays = 0;
        $redDays = 0;
        $bestDay = null;
        $worstDay = null;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dk = sprintf('%04d-%02d-%02d', $curYear, $curMonth, $d);
            $raw = $dailyMap[$dk] ?? null;
            $fin = $raw ? $this->finalizePnlBucket($raw) : $this->finalizePnlBucket($this->emptyPnlBucket());
            $pnl = $fin['realized_pnl'];
            if ($fin['trades'] > 0) {
                if ($pnl > 0) $greenDays++;
                elseif ($pnl < 0) $redDays++;
                if ($bestDay === null || $pnl > $bestDay['pnl']) $bestDay = ['date' => $dk, 'day' => $d, 'pnl' => $pnl];
                if ($worstDay === null || $pnl < $worstDay['pnl']) $worstDay = ['date' => $dk, 'day' => $d, 'pnl' => $pnl];
            }
            $calendarDays[] = [
                'day' => $d,
                'date' => $dk,
                'is_today' => ($d === $curDay),
                'is_future' => ($d > $curDay),
                'pnl' => $pnl,
                'prop_pnl_pct' => $toPropPct((float)$pnl),
                'trades' => $fin['trades'],
                'wins' => $fin['wins'],
            ];
        }

        $curMonthFin = $this->finalizePnlBucket($monthlyMap[$curMonthKey]);
        $curDayFin = $this->finalizePnlBucket($dailyMap[$curDayKey]);
        $curWeekFin = $this->finalizePnlBucket($weeklyMap[$curWeekKey]);
        $curYearFin = $this->finalizePnlBucket($yearlyMap[$curYearKey]);
        $curMonthFin['prop_pnl_pct'] = $toPropPct((float)$curMonthFin['realized_pnl']);
        $curDayFin['prop_pnl_pct'] = $toPropPct((float)$curDayFin['realized_pnl']);
        $curWeekFin['prop_pnl_pct'] = $toPropPct((float)$curWeekFin['realized_pnl']);
        $curYearFin['prop_pnl_pct'] = $toPropPct((float)$curYearFin['realized_pnl']);
        foreach ($monthlyRows as &$mr) {
            $mr['prop_pnl_pct'] = $toPropPct((float)($mr['realized_pnl'] ?? 0.0));
        }
        unset($mr);
        foreach ($yearlyRows as &$yr) {
            $yr['prop_pnl_pct'] = $toPropPct((float)($yr['realized_pnl'] ?? 0.0));
        }
        unset($yr);

        $curMonthNet = round($curMonthFin['realized_pnl'] + $totalFloatingPnl, 2);
        $curMonthRoi = $mt5Balance > 0 ? round(($curMonthFin['realized_pnl'] / $mt5Balance) * 100.0, 2) : 0.0;

        return [
            'current_month_hero' => array_merge($curMonthFin, [
                'month_key' => $curMonthKey,
                'month_label' => gmdate('F Y', $bdtNow),
                'day_of_month' => $curDay,
                'days_in_month' => $daysInMonth,
                'days_remaining' => max(0, $daysInMonth - $curDay),
                'month_progress_pct' => round(($curDay / max(1, $daysInMonth)) * 100.0, 1),
                'floating_pnl' => round($totalFloatingPnl, 2),
                'net_pnl' => $curMonthNet,
                'prop_net_pct' => $toPropPct($curMonthNet),
                'roi_pct' => $curMonthRoi,
                'green_days' => $greenDays,
                'red_days' => $redDays,
                'best_day' => $bestDay,
                'worst_day' => $worstDay,
                'first_day_dow' => $firstDayDow,
                'next_reset_label' => $nextResetLabel,
            ]),
            'periods' => [
                'today' => array_merge(['label' => gmdate('d M Y', $bdtNow)], $curDayFin),
                'this_week' => array_merge(['label' => $weekLabels[$curWeekKey] ?? $curWeekKey], $curWeekFin),
                'this_month' => array_merge(['label' => gmdate('F Y', $bdtNow)], $curMonthFin),
                'this_year' => array_merge(['label' => $curYearKey . ' YTD'], $curYearFin),
            ],
            'current_week_key' => $curWeekKey,
            'current_week_days' => $currentWeekDays,
            'calendar_days' => $calendarDays,
            'daily_rows' => $dailyRows,
            'weekly_rows' => $weeklyRows,
            'monthly_rows' => $monthlyRows,
            'yearly_rows' => $yearlyRows,
        ];
    }
}
