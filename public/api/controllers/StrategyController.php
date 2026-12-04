<?php
declare(strict_types=1);

class StrategyController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(): void
    {
        $models = $this->db->listRegistryModels('strategies');
        json_response(true, $models, 'Strategies retrieved');
    }

    public function save(array $body): void
    {
        $modelId = trim((string)($body['model_id'] ?? ''));
        if ($modelId === '') {
            json_response(false, null, 'model_id is required', 400);
        }

        $existing = $this->db->getRegistryModelById('strategies', $modelId);
        if (!$existing) {
            json_response(false, null, "Strategy '{$modelId}' not found", 404);
        }

        if (!empty($body['reset'])) {
            $updated = $this->db->saveRegistryModelConfig('strategies', $modelId, null, true);
            json_response(true, $updated, "Reset {$existing['display_name']} to defaults");
        }

        $cfg = $body['config'] ?? null;
        if (!is_array($cfg)) {
            json_response(false, null, 'config object is required', 400);
        }

        $clean = $this->validateConfig($modelId, $cfg);
        $updated = $this->db->saveRegistryModelConfig('strategies', $modelId, $clean, false);
        json_response(true, $updated, "Saved {$existing['display_name']} settings");
    }

    private function validateConfig(string $modelId, array $cfg): array
    {
        if ($modelId !== 'ema_trend_pullback_atr') {
            return $cfg;
        }

        $fastEma = isset($cfg['fast_ema']) && is_numeric($cfg['fast_ema']) ? (int)$cfg['fast_ema'] : 0;
        $slowEma = isset($cfg['slow_ema']) && is_numeric($cfg['slow_ema']) ? (int)$cfg['slow_ema'] : 0;
        $atrPeriod = isset($cfg['atr_period']) && is_numeric($cfg['atr_period']) ? (int)$cfg['atr_period'] : 0;
        $atrMult = isset($cfg['atr_sl_multiplier']) && is_numeric($cfg['atr_sl_multiplier'])
            ? round((float)$cfg['atr_sl_multiplier'], 6) : 0.0;
        $rrRatio = isset($cfg['rr_ratio']) && is_numeric($cfg['rr_ratio'])
            ? round((float)$cfg['rr_ratio'], 6) : 0.0;
        $maxSpread = isset($cfg['max_spread_to_sl_pct']) && is_numeric($cfg['max_spread_to_sl_pct'])
            ? round((float)$cfg['max_spread_to_sl_pct'], 6) : 0.0;

        if ($fastEma < 2) {
            json_response(false, null, 'Fast EMA must be at least 2', 400);
        }
        if ($slowEma <= $fastEma) {
            json_response(false, null, 'Slow EMA must be greater than Fast EMA', 400);
        }
        if ($atrPeriod < 2) {
            json_response(false, null, 'ATR Period must be at least 2', 400);
        }
        if ($atrMult <= 0) {
            json_response(false, null, 'ATR SL Multiplier must be greater than 0', 400);
        }
        if ($rrRatio <= 0) {
            json_response(false, null, 'Risk-to-Reward (rr_ratio) must be greater than 0', 400);
        }
        if ($maxSpread <= 0 || $maxSpread > 1.0) {
            json_response(false, null, 'Max Spread / SL Ratio must be between 0.01 and 1.00', 400);
        }

        return [
            'fast_ema' => $fastEma,
            'slow_ema' => $slowEma,
            'atr_period' => $atrPeriod,
            'atr_sl_multiplier' => $atrMult,
            'rr_ratio' => $rrRatio,
            'max_spread_to_sl_pct' => $maxSpread,
        ];
    }
}
