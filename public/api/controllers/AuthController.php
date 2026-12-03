<?php
declare(strict_types=1);

class AuthController
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function login(array $body): void
    {
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($username === '' || $password === '') {
            json_response(false, null, 'Username and password are required', 400);
        }

        $admin = $this->db->findAdminByUsername($username);
        if (!$admin || (int)($admin['is_active'] ?? 0) !== 1) {
            json_response(false, null, 'Invalid username or password', 401);
        }

        if (!verify_user_password($password, (string)$admin['password_hash'])) {
            json_response(false, null, 'Invalid username or password', 401);
        }

        $token = $this->db->createSession((int)$admin['id']);
        unset($admin['password_hash']);

        json_response(true, [
            'token' => $token,
            'admin' => $admin,
        ], 'Login successful');
    }

    public function me(array $body): void
    {
        $token = get_bearer_token($body);
        $admin = $this->db->getAdminByToken($token);
        if (!$admin) {
            json_response(false, null, 'Session expired or invalid', 401);
        }
        json_response(true, $admin, 'Authenticated');
    }

    public function logout(array $body): void
    {
        $token = get_bearer_token($body);
        $this->db->revokeSession($token);
        json_response(true, null, 'Logged out');
    }
}
