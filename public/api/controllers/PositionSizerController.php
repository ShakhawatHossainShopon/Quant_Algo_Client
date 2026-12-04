<?php
declare(strict_types=1);

class PositionSizerController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(): void
    {
        $models = $this->db->listRegistryModels('position_sizers');
        json_response(true, $models, 'Position sizers retrieved');
    }

    public function save(array $body): void
    {
        $modelId = trim((string)($body['model_id'] ?? ''));
        if ($modelId === '') {
            json_response(false, null, 'model_id is required', 400);
        }

        $existing = $this->db->getRegistryModelById('position_sizers', $modelId);
        if (!$existing) {
            json_response(false, null, "Position sizer '{$modelId}' not found", 404);
        }

        if (!empty($body['reset'])) {
            $updated = $this->db->saveRegistryModelConfig('position_sizers', $modelId, null, true);
            json_response(true, $updated, "Reset {$existing['display_name']} to defaults");
        }

        $cfg = $body['config'] ?? null;
        if (!is_array($cfg)) {
            json_response(false, null, 'config object is required', 400);
        }

        $clean = $this->validateConfig($modelId, $cfg);
        $updated = $this->db->saveRegistryModelConfig('position_sizers', $modelId, $clean, false);
        json_response(true, $updated, "Saved {$existing['display_name']} settings");
    }

    private function validateConfig(string $modelId, array $cfg): array
    {
        if ($modelId !== 'universal_position_sizer') {
            return $cfg;
        }

        $tol = isset($cfg['risk_tolerance']) && is_numeric($cfg['risk_tolerance'])
            ? round((float)$cfg['risk_tolerance'], 6) : -1.0;

        if ($tol < 0) {
            json_response(false, null, 'Risk Tolerance must be >= 0', 400);
        }

        return [
            'risk_tolerance' => $tol,
        ];
    }
}
