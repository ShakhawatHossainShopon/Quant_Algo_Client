<?php
declare(strict_types=1);

class HedgeController
{
    private Database $db;

    private const ALLOWED_ACTIONS = [
        'sync_budget',
        'scan_strategies',
        'refresh_watcher',
        'create_hedge_unit',
        'delete_hedge_unit',
        'toggle_unit_auto_tp',
        'open_hedge_pair',
        'close_hedge_pair',
        'take_profit_leg',
        'rebalance_hedge_ratio',
    ];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function snapshot(): void
    {
        $snap = $this->db->getHedgeSnapshot();
        $budgets = $this->db->getDepartmentBudgets();
        $hb = round((float)($budgets['hedge'] ?? 0.0), 2);
        $snap['base_cap_usd'] = $hb;
        $snap['hedge_budget_usd'] = $hb;

        $positions = is_array($snap['positions'] ?? null) ? $snap['positions'] : [];
        $closed = is_array($snap['closed_trades'] ?? null) ? $snap['closed_trades'] : [];
        $realized = 0.0;
        foreach ($closed as $c) {
            if (is_array($c)) $realized += (float)($c['realized_pnl_usd'] ?? 0.0);
        }
        if (isset($snap['realized_pnl_usd']) && abs((float)$snap['realized_pnl_usd']) > 0 && abs($realized) < 0.001) {
            $realized = (float)$snap['realized_pnl_usd'];
        }
        $heldRisk = 0.0;
        $fltPnl = 0.0;
        foreach ($positions as $p) {
            if (!is_array($p)) continue;
            $heldRisk += (float)($p['allocated_risk_usd'] ?? $p['allocated_usd'] ?? 0.0);
            $fltPnl += (float)($p['net_pnl_usd'] ?? 0.0);
        }
        $hedgeCap = round(max(0.0, $hb + $realized), 2);
        $liveEq = round(max(0.0, $hedgeCap + $fltPnl), 2);
        $profitBuf = round(max(0.0, $fltPnl), 2);
        $availCap = round(max(0.0, $liveEq - $heldRisk), 2);

        $snap['hedge_cap_usd'] = $hedgeCap;
        $snap['hedge_balance_usd'] = $hedgeCap;
        $snap['live_equity_usd'] = $liveEq;
        $snap['hedge_equity_usd'] = $liveEq;
        $snap['realized_pnl_usd'] = round($realized, 2);
        $snap['floating_pnl_usd'] = round($fltPnl, 2);
        $snap['held_risk_usd'] = round($heldRisk, 2);
        $snap['allocated_usd'] = round($heldRisk, 2);
        $snap['profit_buffer_usd'] = $profitBuf;
        $snap['available_cap_usd'] = $availCap;
        $snap['remaining_usd'] = $availCap;
        $snap['halted'] = false;

        if (empty($snap['account_margin']) || !is_array($snap['account_margin'])) {
            $vpsSnap = $this->db->getSnapshot();
            $acc = is_array($vpsSnap['account'] ?? null) ? $vpsSnap['account'] : [];
            $snap['account_margin'] = [
                'margin_used' => round((float)($acc['margin'] ?? 0.0), 2),
                'margin_free' => round((float)($acc['margin_free'] ?? 0.0), 2),
                'margin_level' => round((float)($acc['margin_level'] ?? 0.0), 2),
                'equity' => round((float)($acc['equity'] ?? 0.0), 2),
                'balance' => round((float)($acc['balance'] ?? 0.0), 2),
            ];
        }

        json_response(true, [
            'snapshot' => $snap,
            'hedge_budget_usd' => $hb,
            'recent_commands' => $this->db->listRecentHedgeCommands(15),
        ], 'Hedge snapshot retrieved');
    }

    public function analytics(): void
    {
        $snap = $this->db->getHedgeSnapshot();
        json_response(true, [
            'analytics' => $snap['analytics'] ?? [],
            'closed_trades' => $snap['closed_trades'] ?? [],
            'updated_at' => $snap['updated_at'] ?? null,
        ], 'Hedge analytics retrieved');
    }

    public function enqueueCommand(array $body): void
    {
        $action = strtolower(trim((string)($body['action'] ?? '')));
        if (!in_array($action, self::ALLOWED_ACTIONS, true)) {
            json_response(false, null, 'Unsupported hedge action', 400);
        }
        $payload = is_array($body['payload'] ?? null) ? $body['payload'] : [];
        $legA = strtoupper(trim((string)($payload['leg_a_symbol'] ?? '')));
        $legB = strtoupper(trim((string)($payload['leg_b_symbol'] ?? '')));
        if (str_contains($legA, 'XAU') || str_contains($legA, 'GOLD') || str_contains($legB, 'XAU') || str_contains($legB, 'GOLD')) {
            json_response(false, null, 'GOLD/XAU is permanently excluded from Hedge Trading', 400);
        }
        if (in_array($action, ['open_hedge_pair', 'create_hedge_unit'], true)) {
            $budgets = $this->db->getDepartmentBudgets();
            $payload['hedge_budget_usd'] = round((float)($budgets['hedge'] ?? 0.0), 2);
        }
        $cmd = $this->db->enqueueHedgeCommand($action, $payload);
        json_response(true, ['command' => $cmd], "Queued hedge command #{$cmd['id']} ({$action})");
    }

    public function simulate(array $body): void
    {
        $strategy = trim((string)($body['strategy'] ?? 'stat_arb_pair'));
        $horizon = strtoupper(trim((string)($body['horizon'] ?? '3M')));
        $days = match ($horizon) {
            '1W' => 5,
            '1M' => 21,
            '3M' => 63,
            '6M' => 126,
            '1Y' => 252,
            default => 63,
        };
        $cap = max(10.0, (float)($body['capital_usd'] ?? 500.0));
        $corr = max(0.1, min(0.99, (float)($body['corr'] ?? 0.85)));
        $zEntry = (float)($body['z_entry'] ?? 2.0);
        $swapDaily = (float)($body['net_swap_daily_usd'] ?? 0.25);

        $dailyMu = match ($strategy) {
            'positive_carry_hedge' => ($swapDaily / max(100.0, $cap)) + 0.0001,
            'volatility_range_hedge' => 0.0009,
            'tail_risk_shield' => 0.0004,
            default => 0.0011 * max(0.5, min(2.0, abs($zEntry) / 2.0)) * max(0.4, $corr),
        };
        $dailySig = match ($strategy) {
            'positive_carry_hedge' => 0.0035 * max(0.3, 1.15 - $corr),
            'volatility_range_hedge' => 0.0065,
            'tail_risk_shield' => 0.0085,
            default => 0.0055 * max(0.35, 1.2 - $corr),
        };

        $step = max(1, (int)floor(($days + 1) / 50));
        $curve = [];
        for ($d = 0; $d <= $days; $d += $step) {
            $p50 = $cap * exp($dailyMu * $d);
            $band = $cap * $dailySig * sqrt(max(1, $d)) * 1.28;
            $curve[] = [
                'day' => $d,
                'p10' => round(max(1.0, $p50 - $band), 2),
                'p50' => round($p50, 2),
                'p90' => round($p50 + $band, 2),
            ];
        }
        $endP50 = $cap * exp($dailyMu * $days);
        $endBand = $cap * $dailySig * sqrt($days) * 1.28;

        json_response(true, [
            'strategy' => $strategy,
            'horizon' => $horizon,
            'days' => $days,
            'initial_capital' => round($cap, 2),
            'end_p10' => round(max(1.0, $endP50 - $endBand), 2),
            'end_p50' => round($endP50, 2),
            'end_p90' => round($endP50 + $endBand, 2),
            'expected_return_pct' => round((($endP50 - $cap) / $cap) * 100.0, 2),
            'max_spread_drawdown_pct' => round(min(25.0, $dailySig * sqrt($days) * 110.0), 2),
            'curve' => $curve,
        ], 'Hedge simulation completed');
    }

    public function pendingCommands(?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }
        json_response(true, ['commands' => $this->db->getPendingHedgeCommands(15)], 'Pending hedge commands fetched');
    }

    public function commandAck(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }
        $cmdId = (int)($body['command_id'] ?? 0);
        if ($cmdId <= 0) {
            json_response(false, null, 'Invalid command_id', 400);
        }
        $status = strtoupper((string)($body['status'] ?? 'DONE'));
        $msg = (string)($body['message'] ?? '');
        $res = $body['result'] ?? null;
        if (is_array($res) && isset($res['snapshot']) && is_array($res['snapshot'])) {
            $this->db->saveHedgeSnapshot($res['snapshot']);
        }
        $ok = $this->db->ackHedgeCommand($cmdId, $status, $msg, $res);
        json_response($ok, ['command_id' => $cmdId, 'status' => $status], $ok ? 'Hedge command acknowledged' : 'Command not found', $ok ? 200 : 404);
    }
}
