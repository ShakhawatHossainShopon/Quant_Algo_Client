<?php
declare(strict_types=1);

class BarWatchController
{
    private Database $db;
    private const ALLOWED_VIEWS = ['m1', 'm3', 'm5', 'm15', 'm30', 'h1', 'h4'];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function readState(): array
    {
        $raw = (string)$this->db->getSetting('bar_watch_state', '');
        $data = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            $data = [];
        }
        $view = in_array((string)($data['view'] ?? 'm5'), self::ALLOWED_VIEWS, true)
            ? (string)$data['view']
            : 'm5';
        $checkinUnix = isset($data['checkin_unix']) && is_numeric($data['checkin_unix']) && (int)$data['checkin_unix'] > 0
            ? (int)$data['checkin_unix']
            : null;
        $bellEnabled = array_key_exists('bell_enabled', $data) ? (bool)$data['bell_enabled'] : true;

        return [
            'checkin_unix' => $checkinUnix,
            'view' => $view,
            'bell_enabled' => $bellEnabled,
            'server_now_unix' => time(),
        ];
    }

    public function getState(): void
    {
        json_response(true, $this->readState(), 'Bar Watch state retrieved');
    }

    public function saveState(array $body): void
    {
        $cur = $this->readState();

        if (array_key_exists('checkin_unix', $body)) {
            $val = $body['checkin_unix'];
            $cur['checkin_unix'] = ($val !== null && is_numeric($val) && (int)$val > 0) ? (int)$val : null;
        }
        if (array_key_exists('view', $body)) {
            $v = strtolower(trim((string)$body['view']));
            if (in_array($v, self::ALLOWED_VIEWS, true)) {
                $cur['view'] = $v;
            }
        }
        if (array_key_exists('bell_enabled', $body)) {
            $cur['bell_enabled'] = (bool)$body['bell_enabled'];
        }

        $this->db->setSetting('bar_watch_state', json_encode([
            'checkin_unix' => $cur['checkin_unix'],
            'view' => $cur['view'],
            'bell_enabled' => $cur['bell_enabled'],
        ]));

        $cur['server_now_unix'] = time();
        json_response(true, $cur, 'Bar Watch state saved');
    }
}
