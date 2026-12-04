<?php
declare(strict_types=1);

class RiskModelController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(): void
    {
        $models = $this->db->listRiskModels();
        json_response(true, $models, 'Risk models retrieved');
    }

    public function save(array $body): void
    {
        $modelId = trim((string)($body['model_id'] ?? ''));
        if ($modelId === '') {
            json_response(false, null, 'model_id is required', 400);
        }

        $existing = $this->db->getRiskModelById($modelId);
        if (!$existing) {
            json_response(false, null, "Risk model '{$modelId}' not found", 404);
        }

        $reset = !empty($body['reset']);
        if ($reset) {
            $updated = $this->db->saveRiskModelConfig($modelId, null, true);
            json_response(true, $updated, "Reset {$existing['display_name']} to defaults");
        }

        $cfg = $body['config'] ?? null;
        if (!is_array($cfg)) {
            json_response(false, null, 'config object is required', 400);
        }

        $clean = $this->validateConfig($modelId, $cfg);
        $updated = $this->db->saveRiskModelConfig($modelId, $clean, false);
        json_response(true, $updated, "Saved {$existing['display_name']} settings");
    }

    private function validateConfig(string $modelId, array $cfg): array
    {
        if ($modelId !== 'four_step_dynamic_risk_model') {
            return $cfg;
        }

        $allocated = isset($cfg['allocated_capital']) && is_numeric($cfg['allocated_capital'])
            ? round((float)$cfg['allocated_capital'], 6) : 0.0;
        $target = isset($cfg['profit_target']) && is_numeric($cfg['profit_target'])
            ? round((float)$cfg['profit_target'], 6) : 0.0;
        $floor = isset($cfg['terminal_floor']) && is_numeric($cfg['terminal_floor'])
            ? round((float)$cfg['terminal_floor'], 6) : -1.0;
        $rr = isset($cfg['rr_ratio']) && is_numeric($cfg['rr_ratio'])
            ? round((float)$cfg['rr_ratio'], 6) : 0.0;
        $maxOpen = isset($cfg['max_open_trades']) && is_numeric($cfg['max_open_trades'])
            ? (int)$cfg['max_open_trades'] : 0;

        if ($allocated <= 0) {
            json_response(false, null, 'Allocated Capital must be greater than 0', 400);
        }
        if ($target <= $allocated) {
            json_response(false, null, 'Profit Target must be greater than Allocated Capital', 400);
        }
        if ($floor < 0 || $floor >= $allocated) {
            json_response(false, null, 'Terminal Floor must be >= 0 and less than Allocated Capital', 400);
        }
        if ($rr <= 0) {
            json_response(false, null, 'Risk-to-Reward (rr_ratio) must be greater than 0', 400);
        }
        if ($maxOpen < 1) {
            json_response(false, null, 'Max Open Trades must be at least 1', 400);
        }

        $profitTiers = $cfg['profit_tiers'] ?? null;
        $ddTiers = $cfg['dd_tiers'] ?? null;
        if (!is_array($profitTiers) || count($profitTiers) !== 4) {
            json_response(false, null, 'profit_tiers must contain exactly 4 steps', 400);
        }
        if (!is_array($ddTiers) || count($ddTiers) !== 4) {
            json_response(false, null, 'dd_tiers must contain exactly 4 steps', 400);
        }

        $cleanProfit = [];
        foreach (array_values($profitTiers) as $idx => $t) {
            if (!is_array($t)) {
                json_response(false, null, 'Invalid profit tier entry', 400);
            }
            $step = isset($t['step']) && is_numeric($t['step']) ? (int)$t['step'] : ($idx + 1);
            $min = isset($t['min']) && is_numeric($t['min']) ? round((float)$t['min'], 6) : null;
            $max = isset($t['max']) && is_numeric($t['max']) ? round((float)$t['max'], 6) : null;
            $cushion = isset($t['cushion']) && is_numeric($t['cushion']) ? round((float)$t['cushion'], 6) : null;
            $risk = isset($t['risk']) && is_numeric($t['risk']) ? round((float)$t['risk'], 6) : null;
            if ($min === null || $max === null || $cushion === null || $risk === null || $risk <= 0 || $max <= $min) {
                json_response(false, null, "Invalid Profit Scaling Step {$step}: require risk > 0 and max > min", 400);
            }
            $cleanProfit[] = [
                'step' => $step,
                'min' => $min,
                'max' => $max,
                'cushion' => $cushion,
                'risk' => $risk,
            ];
        }

        $cleanDd = [];
        foreach (array_values($ddTiers) as $idx => $t) {
            if (!is_array($t)) {
                json_response(false, null, 'Invalid drawdown tier entry', 400);
            }
            $step = isset($t['step']) && is_numeric($t['step']) ? (int)$t['step'] : ($idx + 1);
            $max = isset($t['max']) && is_numeric($t['max']) ? round((float)$t['max'], 6) : null;
            $min = isset($t['min']) && is_numeric($t['min']) ? round((float)$t['min'], 6) : null;
            $cushion = isset($t['cushion']) && is_numeric($t['cushion']) ? round((float)$t['cushion'], 6) : null;
            $risk = isset($t['risk']) && is_numeric($t['risk']) ? round((float)$t['risk'], 6) : null;
            if ($min === null || $max === null || $cushion === null || $risk === null || $risk <= 0 || $max <= $min) {
                json_response(false, null, "Invalid Drawdown Defense Step {$step}: require risk > 0 and max > min", 400);
            }
            $cleanDd[] = [
                'step' => $step,
                'max' => $max,
                'min' => $min,
                'cushion' => $cushion,
                'risk' => $risk,
            ];
        }

        return [
            'allocated_capital' => $allocated,
            'profit_target' => $target,
            'terminal_floor' => $floor,
            'rr_ratio' => $rr,
            'max_open_trades' => $maxOpen,
            'profit_tiers' => $cleanProfit,
            'dd_tiers' => $cleanDd,
        ];
    }
}
