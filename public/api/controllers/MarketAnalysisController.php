<?php
declare(strict_types=1);

class MarketAnalysisController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(): void
    {
        $models = $this->db->listRegistryModels('market_analysis_models');
        json_response(true, $models, 'Market analysis blueprints retrieved');
    }

    public function save(array $body): void
    {
        $modelId = trim((string)($body['model_id'] ?? ''));
        if ($modelId === '') {
            json_response(false, null, 'model_id is required', 400);
        }

        $existing = $this->db->getRegistryModelById('market_analysis_models', $modelId);
        if (!$existing) {
            json_response(false, null, "Market analysis blueprint '{$modelId}' not found", 404);
        }

        if (!empty($body['reset'])) {
            $updated = $this->db->saveRegistryModelConfig('market_analysis_models', $modelId, null, true);
            json_response(true, $updated, "Reset {$existing['display_name']} to defaults");
        }

        $cfg = $body['config'] ?? null;
        if (!is_array($cfg)) {
            json_response(false, null, 'config object is required', 400);
        }

        $updated = $this->db->saveRegistryModelConfig('market_analysis_models', $modelId, $cfg, false);
        json_response(true, $updated, "Saved {$existing['display_name']} settings");
    }
}
