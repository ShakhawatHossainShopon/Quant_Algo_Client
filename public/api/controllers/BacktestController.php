<?php
declare(strict_types=1);

class BacktestController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listJobs(): void
    {
        $jobs = $this->db->listBacktestJobs(30);
        json_response(true, $jobs, 'Backtest jobs retrieved');
    }

    public function getJob(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid backtest job id required', 400);
        }
        $job = $this->db->getBacktestJob($id);
        if (!$job) {
            json_response(false, null, "Backtest job #{$id} not found", 404);
        }
        json_response(true, $job, 'Backtest job retrieved');
    }

    public function createJob(array $body): void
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
                json_response(false, null, 'Multi-Asset Backtest requires between 2 and 5 unique MT5 symbols', 400);
            }
        } elseif (empty($rawSymbols)) {
            json_response(false, null, 'MT5 symbol is required', 400);
        }

        $symbol = $rawSymbols[0];
        $timeframe = strtoupper(trim((string)($body['timeframe'] ?? 'M5')));
        $dateFrom = trim((string)($body['date_from'] ?? ''));
        $dateTo = trim((string)($body['date_to'] ?? ''));
        $runName = trim((string)($body['run_name'] ?? ''));
        $autoRollover = !empty($body['auto_rollover']);

        $allowedTf = ['M1', 'M5', 'M15', 'M30', 'H1', 'H4', 'D1'];
        if (!in_array($timeframe, $allowedTf, true)) {
            json_response(false, null, 'Invalid timeframe. Allowed: ' . implode(', ', $allowedTf), 400);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}/', $dateTo)) {
            json_response(false, null, 'Valid date_from and date_to (YYYY-MM-DD) are required', 400);
        }
        if ($dateTo < $dateFrom) {
            json_response(false, null, 'End date must be on or after start date', 400);
        }

        if ($runName === '') {
            if ($assetMode === 'multi') {
                $shortList = implode(', ', array_slice($rawSymbols, 0, 3)) . (count($rawSymbols) > 3 ? ' +' . (count($rawSymbols) - 3) : '');
                $runName = "Multi (" . count($rawSymbols) . "): {$shortList} {$timeframe} ({$dateFrom} to {$dateTo})";
            } else {
                $runName = "{$symbol} {$timeframe} ({$dateFrom} to {$dateTo})";
            }
        }
        $runName = substr($runName, 0, 120);

        $strategyId = trim((string)($body['strategy_id'] ?? 'ema_pullback_ms_mss_less_dd'));
        $riskModelId = trim((string)($body['risk_model_id'] ?? 'four_step_dynamic_risk_model'));
        $ddModelId = trim((string)($body['daily_drawdown_id'] ?? 'daily_trade_safeguard'));
        $biasModelId = trim((string)($body['daily_bias_id'] ?? 'ict_d1_daily_bias'));
        $sizerId = trim((string)($body['position_sizer_id'] ?? 'universal_position_sizer'));

        $strategyCfg = is_array($body['strategy_config'] ?? null) ? $body['strategy_config'] : [];
        $riskCfg = is_array($body['risk_config'] ?? null) ? $body['risk_config'] : [];
        $ddCfg = is_array($body['daily_drawdown_config'] ?? null) ? $body['daily_drawdown_config'] : [];
        $biasCfg = is_array($body['daily_bias_config'] ?? null) ? $body['daily_bias_config'] : [];
        $sizerCfg = is_array($body['position_sizer_config'] ?? null) ? $body['position_sizer_config'] : [];

        // Validate key risk invariants for independent per-run config
        if (isset($riskCfg['allocated_capital'])) {
            $cap = (float)$riskCfg['allocated_capital'];
            $tgt = isset($riskCfg['profit_target']) ? (float)$riskCfg['profit_target'] : ($cap * 1.1);
            $flr = isset($riskCfg['terminal_floor']) ? (float)$riskCfg['terminal_floor'] : ($cap * 0.9);
            if ($cap <= 0 || $tgt <= $cap || $flr < 0 || $flr >= $cap) {
                json_response(false, null, 'Invalid per-run Risk Model bounds: require 0 <= floor < capital < target', 400);
            }
        }

        if ($assetMode === 'multi') {
            $riskCfg['max_open_per_asset'] = 1;
            $mot = isset($riskCfg['max_open_trades']) ? (int)$riskCfg['max_open_trades'] : count($rawSymbols);
            $riskCfg['max_open_trades'] = max(1, min(5, $mot));
        }

        $fullConfig = [
            'run_name' => $runName,
            'symbol' => $symbol,
            'asset_mode' => $assetMode,
            'symbols' => $rawSymbols,
            'timeframe' => $timeframe,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'auto_rollover' => $autoRollover,
            'strategy_id' => $strategyId,
            'strategy_config' => $strategyCfg,
            'risk_model_id' => $riskModelId,
            'risk_config' => $riskCfg,
            'daily_drawdown_id' => $ddModelId,
            'daily_drawdown_config' => $ddCfg,
            'daily_bias_id' => $biasModelId,
            'daily_bias_config' => $biasCfg,
            'position_sizer_id' => $sizerId,
            'position_sizer_config' => $sizerCfg,
        ];

        $job = $this->db->createBacktestJob($runName, $symbol, $timeframe, $dateFrom, $dateTo, $fullConfig);
        json_response(true, $job, "Backtest #{$job['id']} queued — running on Laptop VPS MT5");
    }

    public function deleteJob(int $id): void
    {
        if ($id <= 0) {
            json_response(false, null, 'Valid backtest job id required', 400);
        }
        $deleted = $this->db->deleteBacktestJob($id);
        if (!$deleted) {
            json_response(false, null, "Backtest job #{$id} not found", 404);
        }
        json_response(true, ['id' => $id, 'deleted' => true], "Deleted backtest #{$id}");
    }

    public function report(array $body, ?string $vpsKey): void
    {
        if (!verify_vps_key($vpsKey)) {
            json_response(false, null, 'Invalid or missing X-VPS-Key', 401);
        }

        $jobId = (int)($body['job_id'] ?? 0);
        if ($jobId <= 0) {
            json_response(false, null, 'job_id is required', 400);
        }

        $status = strtoupper(trim((string)($body['status'] ?? 'COMPLETED')));
        $result = $body['result'] ?? null;
        $err = isset($body['error_message']) && $body['error_message'] !== null
            ? (string)$body['error_message']
            : null;

        $updated = $this->db->completeBacktestJob($jobId, $status, $result, $err);
        json_response(true, ['job_id' => $jobId, 'updated' => $updated, 'status' => $status], 'Backtest report recorded');
    }
}
