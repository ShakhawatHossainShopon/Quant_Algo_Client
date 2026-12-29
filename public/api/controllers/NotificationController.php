<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/NotificationService.php';

class NotificationController
{
    private NotificationService $svc;

    public function __construct(Database $db)
    {
        $this->svc = new NotificationService($db);
    }

    public function listAll(): void
    {
        $cat = isset($_GET['category']) ? (string)$_GET['category'] : 'all';
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 60;
        json_response(true, $this->svc->listAll($cat, $limit), 'Notifications retrieved');
    }

    public function markRead(array $body): void
    {
        $all = !empty($body['all']);
        $id = isset($body['id']) && is_numeric($body['id']) ? (int)$body['id'] : null;
        $cat = isset($body['category']) ? (string)$body['category'] : 'all';
        json_response(true, $this->svc->markRead($id, $all, $cat), 'Notifications updated');
    }

    public function clear(array $body): void
    {
        $cat = isset($body['category']) ? (string)$body['category'] : 'all';
        json_response(true, $this->svc->clear($cat), 'Notifications cleared');
    }
}
