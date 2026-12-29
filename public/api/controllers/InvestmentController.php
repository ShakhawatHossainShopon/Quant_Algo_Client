<?php
declare(strict_types=1);

class InvestmentController
{
    private Database $db;

    private const ALLOWED_ACTIONS = [
        'sync_budget',
        'add_asset',
        'remove_asset',
        'seed_core_assets',
        'update_tier_split',
        'create_basket',
        'delete_basket',
        'analyze_long_term',
        'analyze_tier',
        'run_analysis',
        'open_basket_position',
        'trim_position',
        'add_position',
        'close_position',
        'hedge_lock_position',
        'unlock_hedge',
        'offset_close_hedge',
    ];

    private const REVIEW_TIERS = [
        'long_term' => 30,
        'mid_term' => 15,
        'short_term' => 7,
    ];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function readReviewCheckins(): array
    {
        $raw = (string)$this->db->getSetting('investment_review_checkins', '');
        $saved = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($saved)) {
            $saved = [];
        }
        $tiers = [];
        foreach (self::REVIEW_TIERS as $key => $intervalDays) {
            $row = is_array($saved[$key] ?? null) ? $saved[$key] : [];
            $ts = isset($row['last_checkin_unix']) && is_numeric($row['last_checkin_unix']) && (int)$row['last_checkin_unix'] > 0
                ? (int)$row['last_checkin_unix']
                : null;
            $cnt = isset($row['checkin_count']) && is_numeric($row['checkin_count'])
                ? max(0, (int)$row['checkin_count'])
                : 0;
            $tiers[$key] = [
                'tier' => $key,
                'interval_days' => $intervalDays,
                'last_checkin_unix' => $ts,
                'checkin_count' => $cnt,
            ];
        }
        return [
            'tiers' => $tiers,
            'server_now_unix' => time(),
        ];
    }

    public function reviewCheckin(array $body): void
    {
        $tier = strtolower(trim((string)($body['tier'] ?? '')));
        if (!array_key_exists($tier, self::REVIEW_TIERS)) {
            json_response(false, null, 'Invalid tier. Expected long_term, mid_term, or short_term', 400);
        }
        $state = $this->readReviewCheckins();
        $tiers = $state['tiers'];
        $now = time();
        $tiers[$tier]['last_checkin_unix'] = $now;
        $tiers[$tier]['checkin_count'] = ((int)$tiers[$tier]['checkin_count']) + 1;

        $this->db->setSetting('investment_review_checkins', json_encode($tiers));
        json_response(true, [
            'tier' => $tier,
            'review_checkins' => [
                'tiers' => $tiers,
                'server_now_unix' => $now,
            ],
        ], 'Portfolio review check-in recorded');
    }

    public function snapshot(): void
    {
        $invSnap = $this->db->getInvestmentSnapshot();
        $budgets = $this->db->getDepartmentBudgets();
        $invBudget = round((float)($budgets['investment'] ?? 0.0), 2);
        if (!isset($invSnap['investment_budget_usd']) || abs((float)$invSnap['investment_budget_usd'] - $invBudget) > 0.01) {
            $invSnap['investment_budget_usd'] = $invBudget;
        }
        $tierCfg = is_array($invSnap['tier_config'] ?? null) ? $invSnap['tier_config'] : [
            'long_term_pct' => 50.0,
            'medium_range_pct' => 30.0,
            'short_term_pct' => 20.0,
        ];
        $ltPct = (float)($tierCfg['long_term_pct'] ?? 50.0);
        $mrPct = (float)($tierCfg['medium_range_pct'] ?? 30.0);
        $stPct = (float)($tierCfg['short_term_pct'] ?? 20.0);
        $ltBudget = round($invBudget * ($ltPct / 100.0), 2);
        $mrBudget = round($invBudget * ($mrPct / 100.0), 2);
        $stBudget = round($invBudget * ($stPct / 100.0), 2);
        $tierCfg['long_term_budget_usd'] = $ltBudget;
        $tierCfg['medium_range_budget_usd'] = $mrBudget;
        $tierCfg['short_term_budget_usd'] = $stBudget;
        $invSnap['tier_config'] = $tierCfg;

        $baskets = is_array($invSnap['baskets'] ?? null) ? $invSnap['baskets'] : [];
        $positions = is_array($invSnap['positions'] ?? null) ? $invSnap['positions'] : [];
        $hedges = is_array($invSnap['hedges'] ?? null) ? $invSnap['hedges'] : [];
        $bTierMap = [];
        foreach ($baskets as $b) {
            if (is_array($b) && isset($b['id'])) {
                $bTierMap[(int)$b['id']] = strtoupper((string)($b['tier'] ?? 'LONG_TERM'));
            }
        }
        $tierStats = is_array($invSnap['tier_stats'] ?? null) ? $invSnap['tier_stats'] : [];
        $tierBudgets = [
            'LONG_TERM' => $ltBudget,
            'MID_TERM' => $mrBudget,
            'SHORT_TERM' => $stBudget,
        ];
        foreach ($tierBudgets as $tKey => $baseCap) {
            $cur = is_array($tierStats[$tKey] ?? null) ? $tierStats[$tKey] : [];
            $tPos = array_filter($positions, fn($p) => is_array($p) && ($bTierMap[(int)($p['basket_id'] ?? 0)] ?? 'LONG_TERM') === $tKey);
            $tHdg = array_filter($hedges, fn($h) => is_array($h) && ($bTierMap[(int)($h['basket_id'] ?? 0)] ?? 'LONG_TERM') === $tKey);
            $heldRisk = 0.0;
            $fltPnl = 0.0;
            foreach ($tPos as $p) {
                $heldRisk += (float)($p['allocated_risk_usd'] ?? $p['allocated_usd'] ?? 0.0);
                $fltPnl += (float)($p['floating_pnl_usd'] ?? 0.0);
            }
            $hdgPnl = 0.0;
            $hdgLoss = 0.0;
            foreach ($tHdg as $h) {
                $net = isset($h['net_locked_pnl_usd'])
                    ? (float)$h['net_locked_pnl_usd']
                    : (isset($h['locked_pnl_usd']) && abs((float)$h['locked_pnl_usd']) > 0
                        ? (float)$h['locked_pnl_usd']
                        : -abs((float)($h['locked_loss_usd'] ?? 0.0)));
                $hdgPnl += $net;
                if ($net < 0) $hdgLoss += abs($net);
            }
            $realized = round((float)($cur['realized_pnl_usd'] ?? 0.0), 2);
            $tierCap = round(max(0.0, $baseCap + $realized), 2);
            $liveEq = round(max(0.0, $tierCap + $fltPnl + $hdgPnl), 2);
            $profitBuf = round(max(0.0, $fltPnl), 2);
            $availCap = round(max(0.0, $liveEq - $heldRisk), 2);
            $covPct = $hdgLoss > 0 ? round(min(100.0, ($profitBuf / $hdgLoss) * 100.0), 1) : ($profitBuf > 0 ? 100.0 : 0.0);
            $tierStats[$tKey] = array_merge($cur, [
                'base_cap_usd' => $baseCap,
                'budget_usd' => $baseCap,
                'tier_cap_usd' => $tierCap,
                'balance_usd' => $tierCap,
                'live_equity_usd' => $liveEq,
                'equity_usd' => $liveEq,
                'held_risk_usd' => round($heldRisk, 2),
                'allocated_usd' => round($heldRisk, 2),
                'profit_buffer_usd' => $profitBuf,
                'available_cap_usd' => $availCap,
                'remaining_usd' => $availCap,
                'floating_pnl_usd' => round($fltPnl, 2),
                'locked_hedge_pnl_usd' => round($hdgPnl, 2),
                'locked_hedge_loss_usd' => round($hdgLoss, 2),
                'hedge_recovery_pct' => $covPct,
                'halted' => false,
            ]);
        }
        $invSnap['tier_stats'] = $tierStats;
        $invSnap['long_term_allocated_usd'] = $tierStats['LONG_TERM']['held_risk_usd'];
        $invSnap['long_term_remaining_usd'] = $tierStats['LONG_TERM']['available_cap_usd'];
        $invSnap['mid_term_allocated_usd'] = $tierStats['MID_TERM']['held_risk_usd'];
        $invSnap['mid_term_remaining_usd'] = $tierStats['MID_TERM']['available_cap_usd'];
        $invSnap['short_term_allocated_usd'] = $tierStats['SHORT_TERM']['held_risk_usd'];
        $invSnap['short_term_remaining_usd'] = $tierStats['SHORT_TERM']['available_cap_usd'];

        if (empty($invSnap['account_margin']) || !is_array($invSnap['account_margin'])) {
            $vpsSnap = $this->db->getSnapshot();
            $acc = is_array($vpsSnap['account'] ?? null) ? $vpsSnap['account'] : [];
            $invSnap['account_margin'] = [
                'margin_used' => round((float)($acc['margin'] ?? 0.0), 2),
                'margin_free' => round((float)($acc['margin_free'] ?? 0.0), 2),
                'margin_level' => round((float)($acc['margin_level'] ?? 0.0), 2),
                'equity' => round((float)($acc['equity'] ?? 0.0), 2),
                'balance' => round((float)($acc['balance'] ?? 0.0), 2),
            ];
        }

        json_response(true, [
            'snapshot' => $invSnap,
            'investment_budget_usd' => $invBudget,
            'recent_commands' => $this->db->listRecentInvestmentCommands(15),
            'review_checkins' => $this->readReviewCheckins(),
        ], 'Investment snapshot retrieved');
    }

    public function enqueueCommand(array $body): void
    {
        $action = strtolower(trim((string)($body['action'] ?? '')));
        if (!in_array($action, self::ALLOWED_ACTIONS, true)) {
            json_response(false, null, 'Unsupported investment action', 400);
        }
        $payload = is_array($body['payload'] ?? null) ? $body['payload'] : [];

        if ($action === 'update_tier_split') {
            $lt = (float)($payload['long_term_pct'] ?? 50.0);
            $mr = (float)($payload['medium_range_pct'] ?? 30.0);
            $st = (float)($payload['short_term_pct'] ?? 20.0);
            if ($lt < 0 || $mr < 0 || $st < 0 || abs(($lt + $mr + $st) - 100.0) > 0.1) {
                json_response(false, null, 'Tier percentages must be non-negative and sum to 100%', 400);
            }
        } elseif ($action === 'create_basket') {
            $name = trim((string)($payload['name'] ?? ''));
            $alloc = (float)($payload['allocated_budget_usd'] ?? 0.0);
            if ($name === '' || $alloc < 0) {
                json_response(false, null, 'Basket name and non-negative budget are required', 400);
            }
        }

        if (in_array($action, ['open_basket_position', 'add_position'], true)) {
            $budgets = $this->db->getDepartmentBudgets();
            $payload['investment_budget_usd'] = round((float)($budgets['investment'] ?? 0.0), 2);
        }

        $cmd = $this->db->enqueueInvestmentCommand($action, $payload);
        json_response(true, ['command' => $cmd], "Queued investment command #{$cmd['id']} ({$action})");
    }

    public function analytics(): void
    {
        $invSnap = $this->db->getInvestmentSnapshot();
        $analytics = is_array($invSnap['analytics'] ?? null) ? $invSnap['analytics'] : [];
        json_response(true, [
            'analytics' => $analytics,
            'tier_stats' => $invSnap['tier_stats'] ?? [],
            'briefings' => $invSnap['briefings'] ?? [],
            'updated_at' => $invSnap['updated_at'] ?? null,
        ], 'Investment analytics retrieved');
    }

    public function history(): void
    {
        $invSnap = $this->db->getInvestmentSnapshot();
        json_response(true, [
            'closed_trades' => is_array($invSnap['closed_trades'] ?? null) ? $invSnap['closed_trades'] : [],
            'history_summary' => is_array($invSnap['history_summary'] ?? null) ? $invSnap['history_summary'] : [],
            'updated_at' => $invSnap['updated_at'] ?? null,
        ], 'Investment history retrieved');
    }

    public function simulate(array $body): void
    {
        $horizon = strtoupper(trim((string)($body['horizon'] ?? '1Y')));
        $horizonDays = match ($horizon) {
            '1W' => 5,
            '2W' => 10,
            '3W' => 15,
            '1M' => 21,
            '6W' => 30,
            '2M' => 42,
            '10W' => 50,
            '3M' => 63,
            '6M' => 126,
            '1Y' => 252,
            '2Y' => 504,
            '5Y' => 1260,
            default => 252,
        };
        $cap = max(10.0, (float)($body['initial_capital'] ?? 1000.0));
        $allocs = is_array($body['allocations'] ?? null) ? $body['allocations'] : [];
        $whatIf = is_array($body['what_if_allocations'] ?? null) ? $body['what_if_allocations'] : null;

        $tier = strtoupper(trim((string)($body['tier'] ?? 'LONG_TERM')));
        $snap = $this->db->getInvestmentSnapshot();
        if ($tier === 'MID_TERM') {
            $analysisAssets = is_array($snap['mid_term_analysis']['assets'] ?? null) ? $snap['mid_term_analysis']['assets'] : [];
        } elseif ($tier === 'SHORT_TERM') {
            $analysisAssets = is_array($snap['short_term_analysis']['assets'] ?? null) ? $snap['short_term_analysis']['assets'] : [];
        } else {
            $analysisAssets = is_array($snap['last_analysis']['assets'] ?? null) ? $snap['last_analysis']['assets'] : [];
        }
        if (empty($analysisAssets) && is_array($snap['last_analysis']['assets'] ?? null)) {
            $analysisAssets = $snap['last_analysis']['assets'];
        }
        $bySym = [];
        foreach ($analysisAssets as $a) {
            if (is_array($a) && !empty($a['symbol'])) {
                $bySym[strtoupper((string)$a['symbol'])] = $a;
            }
        }

        $buildStats = static function (array $items) use ($bySym): array {
            $wSum = 0.0;
            $annDrift = 0.0;
            $annVolSq = 0.0;
            $swapAnn = 0.0;
            foreach ($items as $it) {
                $sym = strtoupper((string)($it['symbol'] ?? ''));
                $w = max(0.0, (float)($it['weight_pct'] ?? 0.0)) / 100.0;
                if ($w <= 0) {
                    continue;
                }
                $a = $bySym[$sym] ?? [];
                $mom60 = (float)($a['momentum_60d_pct'] ?? 2.0);
                $vol = max(6.0, (float)($a['annual_vol_pct'] ?? 15.0)) / 100.0;
                $swap = (float)($a['swap_annual_est_pct'] ?? -0.2) / 100.0;
                $estDrift = max(-0.12, min(0.24, ($mom60 / 100.0) * 1.8));
                $wSum += $w;
                $annDrift += $w * $estDrift;
                $annVolSq += ($w * $vol) * ($w * $vol);
                $swapAnn += $w * $swap;
            }
            $invFrac = min(1.0, $wSum > 0 ? $wSum : 0.8);
            $annVol = max(0.04, sqrt($annVolSq) * 1.15);
            return [$annDrift * $invFrac, $annVol * $invFrac, $swapAnn];
        };

        $runMc = static function (float $drift, float $vol, float $swap, string $scenario, int $seed) use ($cap, $horizonDays): array {
            mt_srand($seed);
            $dailySwap = $swap / 252.0;
            $mu = match ($scenario) {
                'bull' => max($drift * 1.45, 0.14) / 252.0,
                'choppy' => min($drift * 0.15, 0.0) / 252.0,
                default => $drift / 252.0,
            };
            $vMult = match ($scenario) {
                'bull' => 0.9,
                'choppy' => 1.35,
                'crash_blip' => 1.15,
                default => 1.0,
            };
            $dailyVol = ($vol * $vMult) / sqrt(252.0);
            $nSims = 80;
            $paths = [];
            $maxDds = [];
            $shock1 = max(2, (int)($horizonDays * 0.25));
            $shock2 = max($shock1 + 3, (int)($horizonDays * 0.65));

            for ($s = 0; $s < $nSims; $s++) {
                $eq = $cap;
                $peak = $cap;
                $maxDd = 0.0;
                $path = [0 => $cap];
                for ($d = 1; $d <= $horizonDays; $d++) {
                    $u1 = max(1e-7, mt_rand(1, 999999) / 1000000.0);
                    $u2 = mt_rand(1, 999999) / 1000000.0;
                    $z = sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2);
                    $r = $mu + $dailySwap + $dailyVol * $z;
                    if ($scenario === 'crash_blip') {
                        if ($d === $shock1) $r -= 0.15;
                        if ($d === $shock2) $r -= 0.25;
                    }
                    $eq = max(1.0, $eq * (1.0 + $r));
                    if ($eq > $peak) $peak = $eq;
                    $dd = ($peak - $eq) / max(1e-9, $peak);
                    if ($dd > $maxDd) $maxDd = $dd;
                    $path[$d] = $eq;
                }
                $paths[] = $path;
                $maxDds[] = $maxDd * 100.0;
            }

            sort($maxDds);
            $medDd = $maxDds[(int)floor(count($maxDds) * 0.5)] ?? 0.0;
            $step = max(1, (int)floor(($horizonDays + 1) / 45));
            $daysIdx = range(0, $horizonDays, $step);
            if (end($daysIdx) !== $horizonDays) {
                $daysIdx[] = $horizonDays;
            }
            $curve = [];
            foreach ($daysIdx as $d) {
                $vals = array_column($paths, $d);
                sort($vals);
                $n = count($vals);
                $curve[] = [
                    'day' => $d,
                    'p10' => round($vals[(int)floor($n * 0.1)], 2),
                    'p50' => round($vals[(int)floor($n * 0.5)], 2),
                    'p90' => round($vals[(int)floor($n * 0.9)], 2),
                ];
            }
            $last = end($curve);
            return [
                'scenario' => $scenario,
                'end_p10' => $last['p10'],
                'end_p50' => $last['p50'],
                'end_p90' => $last['p90'],
                'return_p10_pct' => round((($last['p10'] - $cap) / $cap) * 100.0, 2),
                'return_p50_pct' => round((($last['p50'] - $cap) / $cap) * 100.0, 2),
                'return_p90_pct' => round((($last['p90'] - $cap) / $cap) * 100.0, 2),
                'max_drawdown_pct' => round($medDd, 2),
                'cumulative_swap_usd' => round($cap * $dailySwap * $horizonDays, 2),
                'curve' => $curve,
            ];
        };

        [$drift, $vol, $swap] = $buildStats($allocs);
        $scenarios = [];
        foreach (['base' => 101, 'bull' => 102, 'crash_blip' => 103, 'choppy' => 104] as $sc => $seed) {
            $scenarios[$sc] = $runMc($drift, $vol, $swap, $sc, $seed);
        }
        $wiItems = $whatIf ?: array_map(static fn($a) => array_merge($a, ['weight_pct' => round(80.0 / max(1, count($allocs)), 2)]), $allocs);
        [$wiD, $wiV, $wiS] = $buildStats($wiItems);
        $scenarios['what_if_compare'] = $runMc($wiD, $wiV, $wiS, 'base', 105);
        $scenarios['what_if_compare']['scenario'] = 'what_if_compare';

        json_response(true, [
            'horizon' => $horizon,
            'trading_days' => $horizonDays,
            'initial_capital' => round($cap, 2),
            'scenarios' => $scenarios,
        ], 'Simulation computed');
    }

    public function pendingCommands(?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }
        json_response(true, ['pending' => $this->db->getPendingInvestmentCommands(15)], 'Pending investment commands');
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
            $this->db->saveInvestmentSnapshot($result['snapshot']);
            unset($result['snapshot']);
        }
        $ok = $this->db->ackInvestmentCommand($cmdId, $status, $message, $result);
        json_response(true, ['command_id' => $cmdId, 'updated' => $ok], 'Investment command ack recorded');
    }
}
