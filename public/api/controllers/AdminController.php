<?php
declare(strict_types=1);

class AdminController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function listAll(): void
    {
        json_response(true, $this->db->listAdmins(), 'Admins retrieved');
    }

    public function create(array $body): void
    {
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $role = trim((string)($body['role'] ?? 'admin'));
        $isActive = isset($body['is_active']) ? (int)$body['is_active'] : 1;

        if ($username === '' || strlen($password) < 6) {
            json_response(false, null, 'Username and password (min 6 chars) are required', 400);
        }

        try {
            $admin = $this->db->createAdmin($username, $email, $password, $role, $isActive);
            json_response(true, $admin, 'Admin created', 201);
        } catch (Throwable $e) {
            json_response(false, null, 'Failed to create admin: ' . $e->getMessage(), 400);
        }
    }

    public function update(array $body): void
    {
        $id = (int)($body['id'] ?? 0);
        if ($id <= 0) {
            json_response(false, null, 'Valid admin id required', 400);
        }
        $updated = $this->db->updateAdmin($id, $body);
        if (!$updated) {
            json_response(false, null, 'Admin not found', 404);
        }
        json_response(true, $updated, 'Admin updated');
    }

    public function delete(array $body, int $currentAdminId): void
    {
        $id = (int)($body['id'] ?? 0);
        if ($id <= 0) {
            json_response(false, null, 'Valid admin id required', 400);
        }
        if ($id === $currentAdminId) {
            json_response(false, null, 'Cannot delete your own active admin account', 400);
        }
        $ok = $this->db->deleteAdmin($id);
        json_response($ok, null, $ok ? 'Admin deleted' : 'Admin not found', $ok ? 200 : 404);
    }
}
