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

    public function overview(): void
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

        $accountMode = (string)$this->db->getSetting('mt5_account_mode', '');
        if ($accountMode === '' || strtoupper($accountMode) === 'UNKNOWN') {
            $accountMode = strtoupper((string)($mc['account_mode'] ?? $acc['trade_mode'] ?? 'UNKNOWN'));
        }

        // Algo Clients Aggregation
        $clients = $this->db->listAlgoClients();
        $algoAllocated = 0.0;
        $algoValuation = 0.0;
        $algoRealizedPnl = 0.0;
        $algoFloatingPnl = 0.0;
        $algoNetPnl = 0.0;
        $algoTotalTrades = 0;
        $algoWins = 0;
        $algoBreakdown = [];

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
                $algoValuation += $val;
            }
            $algoRealizedPnl += $realPnl;
            $algoFloatingPnl += $fltPnl;
            $algoNetPnl += $netPnl;
            $algoTotalTrades += $trades;
            $algoWins += $wins;

            $cfg = is_array($c['config'] ?? null) ? $c['config'] : [];
            $riskCfg = is_array($cfg['risk_config'] ?? null) ? $cfg['risk_config'] : [];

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
                'risk_config' => $riskCfg,
            ];
        }

        // Manual Trade Desk Aggregation
        $manualSnap = $this->db->getManualDeskSnapshot();
        $mSum = is_array($manualSnap['desk_summary'] ?? null) ? $manualSnap['desk_summary'] : [];
        $mCfg = is_array($manualSnap['config'] ?? null) ? $manualSnap['config'] : [];
        $manualAllocated = isset($mSum['allocated_capital']) && is_numeric($mSum['allocated_capital'])
            ? round(max(0.0, (float)$mSum['allocated_capital']), 2) : 0.0;
        $manualValEq = isset($mSum['valuation_equity']) && is_numeric($mSum['valuation_equity'])
            ? round(max(0.0, (float)$mSum['valuation_equity']), 2) : $manualAllocated;
        $manualValuation = round(max($manualAllocated, $manualValEq), 2);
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
            if (is_array($t) && isset($t['pnl']) && (float)$t['pnl'] > 0) {
                $manualWins++;
            }
        }
        $manualWinRate = $manualTotalTrades > 0 ? round(($manualWins / $manualTotalTrades) * 100.0, 1) : 0.0;
        if (isset($mSum['daily_safeguard']['win_rate_pct']) && $manualTotalTrades === 0 && is_numeric($mSum['daily_safeguard']['win_rate_pct'])) {
            $manualWinRate = round((float)$mSum['daily_safeguard']['win_rate_pct'], 1);
        }

        // Pool & Conservation-of-Money Totals
        $algoAllocated = round($algoAllocated, 2);
        $algoValuation = round($algoValuation, 2);
        $algoRealizedPnl = round($algoRealizedPnl, 2);
        $algoFloatingPnl = round($algoFloatingPnl, 2);
        $algoNetPnl = round($algoNetPnl, 2);
        $totalAllocatedValuation = round($algoValuation + $manualValuation, 2);
        $availableToAllocate = round(max(0.0, $mt5Balance - $totalAllocatedValuation), 2);
        $combinedTradingPnl = round($algoNetPnl + $manualNet, 2);

        // Payouts & Deposits Ledger
        $ledgerTotals = $this->db->getCapitalLedgerTotals();
        $entries = $this->db->listCapitalLedger(50);
        $totalDeposited = (float)$ledgerTotals['total_deposited'];
        $totalPayouts = (float)$ledgerTotals['total_payouts'];
        $netPrincipal = (float)$ledgerTotals['net_principal'];
        $hasLedgerActivity = ((int)$ledgerTotals['entry_count']) > 0;
        $trueGrowth = $hasLedgerActivity
            ? round($mt5Equity + $totalPayouts - $totalDeposited, 2)
            : $combinedTradingPnl;

        json_response(true, [
            'mt5_balance_usd' => $mt5Balance,
            'mt5_equity_usd' => $mt5Equity,
            'account_mode' => $accountMode,
            'algo_allocated' => $algoAllocated,
            'algo_valuation' => $algoValuation,
            'algo_net_pnl' => $algoNetPnl,
            'algo_realized_pnl' => $algoRealizedPnl,
            'algo_floating_pnl' => $algoFloatingPnl,
            'algo_total_trades' => $algoTotalTrades,
            'algo_wins' => $algoWins,
            'algo_win_rate_pct' => $algoTotalTrades > 0 ? round(($algoWins / $algoTotalTrades) * 100.0, 1) : 0.0,
            'algo_clients_breakdown' => $algoBreakdown,
            'manual_allocated' => $manualAllocated,
            'manual_valuation' => $manualValuation,
            'manual_equity' => $manualValEq,
            'manual_net_pnl' => $manualNet,
            'manual_realized_pnl' => $manualRealized,
            'manual_floating_pnl' => $manualFloating,
            'manual_total_trades' => $manualTotalTrades,
            'manual_wins' => $manualWins,
            'manual_win_rate_pct' => $manualWinRate,
            'manual_current_tier' => $manualTier,
            'manual_risk_config' => is_array($mCfg['risk_config'] ?? null) ? $mCfg['risk_config'] : [],
            'combined_trading_pnl' => $combinedTradingPnl,
            'total_allocated_valuation' => $totalAllocatedValuation,
            'available_to_allocate' => $availableToAllocate,
            'ledger_summary' => [
                'total_deposited' => $totalDeposited,
                'total_payouts' => $totalPayouts,
                'net_principal' => $netPrincipal,
                'true_account_growth_usd' => $trueGrowth,
                'has_ledger_entries' => $hasLedgerActivity,
                'entry_count' => (int)$ledgerTotals['entry_count'],
            ],
            'entries' => $entries,
        ], 'Capital overview retrieved');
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

        $entry = $this->db->addCapitalLedgerEntry($entryType, $amountUsd, $method, $note, $recordedAt);
        json_response(true, ['entry' => $entry], "{$entryType} of $" . number_format($amountUsd, 2) . ' recorded');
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
