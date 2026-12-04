<?php
declare(strict_types=1);

class DailyDrawdownController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(): void
    {
        $models = $this->db->listRegistryModels('daily_drawdown_models');
        json_response(true, $models, 'Daily drawdown models retrieved');
    }

    public function save(array $body): void
    {
        $modelId = trim((string)($body['model_id'] ?? ''));
        if ($modelId === '') {
            json_response(false, null, 'model_id is required', 400);
        }

        $existing = $this->db->getRegistryModelById('daily_drawdown_models', $modelId);
        if (!$existing) {
            json_response(false, null, "Daily drawdown model '{$modelId}' not found", 404);
        }

        if (!empty($body['reset'])) {
            $updated = $this->db->saveRegistryModelConfig('daily_drawdown_models', $modelId, null, true);
            json_response(true, $updated, "Reset {$existing['display_name']} to defaults");
        }

        $cfg = $body['config'] ?? null;
        if (!is_array($cfg)) {
            json_response(false, null, 'config object is required', 400);
        }

        $clean = $this->validateConfig($modelId, $cfg);
        $updated = $this->db->saveRegistryModelConfig('daily_drawdown_models', $modelId, $clean, false);
        json_response(true, $updated, "Saved {$existing['display_name']} settings");
    }

    private function validateConfig(string $modelId, array $cfg): array
    {
        if ($modelId !== 'daily_trade_safeguard') {
            return $cfg;
        }

        $resetHour = isset($cfg['reset_hour_bdt']) && is_numeric($cfg['reset_hour_bdt'])
            ? (int)$cfg['reset_hour_bdt'] : -1;
        $maxTrades = isset($cfg['max_trades_daily']) && is_numeric($cfg['max_trades_daily'])
            ? (int)$cfg['max_trades_daily'] : 0;
        $maxLosses = isset($cfg['max_daily_losses']) && is_numeric($cfg['max_daily_losses'])
            ? (int)$cfg['max_daily_losses'] : 0;
        $minTradesWr = isset($cfg['min_trades_for_win_rate']) && is_numeric($cfg['min_trades_for_win_rate'])
            ? (int)$cfg['min_trades_for_win_rate'] : 0;
        $minWrPct = isset($cfg['min_win_rate_pct']) && is_numeric($cfg['min_win_rate_pct'])
            ? round((float)$cfg['min_win_rate_pct'], 4) : -1.0;

        if ($resetHour < 0 || $resetHour > 23) {
            json_response(false, null, 'Daily Reset Hour (BDT) must be between 0 and 23', 400);
        }
        if ($maxTrades < 1) {
            json_response(false, null, 'Max Trades Daily must be at least 1', 400);
        }
        if ($maxLosses < 1) {
            json_response(false, null, 'Max Daily Losses must be at least 1', 400);
        }
        if ($minTradesWr < 1) {
            json_response(false, null, 'Min Trades for Win Rate must be at least 1', 400);
        }
        if ($minWrPct < 0 || $minWrPct > 100) {
            json_response(false, null, 'Min Win Rate (%) must be between 0 and 100', 400);
        }

        return [
            'reset_hour_bdt' => $resetHour,
            'max_trades_daily' => $maxTrades,
            'max_daily_losses' => $maxLosses,
            'min_trades_for_win_rate' => $minTradesWr,
            'min_win_rate_pct' => $minWrPct,
        ];
    }
}
