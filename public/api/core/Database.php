<?php
declare(strict_types=1);

class Database
{
    private static ?Database $instance = null;
    private ?PDO $pdo = null;
    private string $engine = 'pdo_sqlite';

    private function __construct()
    {
        $this->ensureStorageDirectory();

        if (extension_loaded('pdo_sqlite')) {
            try {
                $this->pdo = new PDO('sqlite:' . SQLITE_PATH);
                $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $this->pdo->exec('PRAGMA journal_mode=WAL;');
                $this->pdo->exec('PRAGMA synchronous=NORMAL;');
                $this->pdo->exec('PRAGMA busy_timeout=5000;');
                $this->engine = 'pdo_sqlite';
                $this->initSchema();
                return;
            } catch (Throwable $e) {
                $this->pdo = null;
            }
        }

        // Graceful fallback ONLY if pdo_sqlite is unavailable
        $this->engine = 'json_fallback';
        $this->initJsonFallback();
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getEngine(): string
    {
        return $this->engine;
    }

    public function isSqlite(): bool
    {
        return $this->pdo !== null && $this->engine === 'pdo_sqlite';
    }

    private function ensureStorageDirectory(): void
    {
        if (!is_dir(STORAGE_DIR)) {
            @mkdir(STORAGE_DIR, 0755, true);
        }
        $htaccess = STORAGE_DIR . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents(
                $htaccess,
                "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n"
            );
        }
    }

    private function initSchema(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS live_snapshot (
                id INTEGER PRIMARY KEY CHECK (id = 1),
                vps_status TEXT NOT NULL DEFAULT 'OFFLINE',
                vps_mode TEXT NOT NULL DEFAULT 'SCHEDULED_11_20',
                last_heartbeat INTEGER NOT NULL DEFAULT 0,
                power_json TEXT,
                account_json TEXT,
                positions_json TEXT,
                symbols_json TEXT,
                mt5_error TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS downtime_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                started_at TEXT NOT NULL,
                ended_at TEXT,
                duration_seconds INTEGER NOT NULL DEFAULT 0,
                reason TEXT NOT NULL DEFAULT 'UNKNOWN',
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS commands (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                payload_json TEXT,
                status TEXT NOT NULL DEFAULT 'PENDING',
                result_json TEXT,
                message TEXT,
                created_at INTEGER NOT NULL,
                completed_at INTEGER
            );

            CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL DEFAULT '',
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'admin',
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS sessions (
                token_hash TEXT PRIMARY KEY,
                admin_id INTEGER NOT NULL,
                expires_at INTEGER NOT NULL,
                created_at INTEGER NOT NULL
            );
        ");

        $nowIso = gmdate('c');
        $stmt = $this->pdo->prepare("
            INSERT OR IGNORE INTO live_snapshot (id, vps_status, vps_mode, last_heartbeat, updated_at)
            VALUES (1, 'OFFLINE', 'SCHEDULED_11_20', 0, :now)
        ");
        $stmt->execute([':now' => $nowIso]);

        // Seed default admin if admins table is empty
        $count = (int)$this->pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($count === 0) {
            $ins = $this->pdo->prepare("
                INSERT INTO admins (username, email, password_hash, role, is_active, created_at)
                VALUES (:u, :e, :p, 'superadmin', 1, :c)
            ");
            $ins->execute([
                ':u' => DEFAULT_ADMIN_USERNAME,
                ':e' => DEFAULT_ADMIN_EMAIL,
                ':p' => DEFAULT_ADMIN_PASSWORD_HASH,
                ':c' => $nowIso,
            ]);
        }
    }

    // ---------- JSON Fallback helpers (only if pdo_sqlite missing) ----------
    private function initJsonFallback(): void
    {
        if (!is_file(JSON_FALLBACK_PATH)) {
            $data = [
                'live_snapshot' => [
                    'id' => 1,
                    'vps_status' => 'OFFLINE',
                    'vps_mode' => 'SCHEDULED_11_20',
                    'last_heartbeat' => 0,
                    'power_json' => null,
                    'account_json' => null,
                    'positions_json' => '[]',
                    'symbols_json' => '[]',
                    'mt5_error' => null,
                    'updated_at' => gmdate('c'),
                ],
                'downtime_logs' => [],
                'commands' => [],
                'admins' => [[
                    'id' => 1,
                    'username' => DEFAULT_ADMIN_USERNAME,
                    'email' => DEFAULT_ADMIN_EMAIL,
                    'password_hash' => DEFAULT_ADMIN_PASSWORD_HASH,
                    'role' => 'superadmin',
                    'is_active' => 1,
                    'created_at' => gmdate('c'),
                ]],
                'sessions' => [],
                'seq' => ['downtime_logs' => 0, 'commands' => 0, 'admins' => 1],
            ];
            $this->saveJson($data);
        }
    }

    private function loadJson(): array
    {
        $raw = @file_get_contents(JSON_FALLBACK_PATH);
        $decoded = $raw ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $this->initJsonFallback();
            $decoded = json_decode((string)file_get_contents(JSON_FALLBACK_PATH), true);
        }
        return $decoded;
    }

    private function saveJson(array $data): void
    {
        $data['downtime_logs'] = array_slice($data['downtime_logs'], -10);
        $cutoff = time() - 60;
        $data['commands'] = array_values(array_filter($data['commands'], function ($c) use ($cutoff) {
            return ($c['status'] ?? 'PENDING') === 'PENDING' || (($c['completed_at'] ?? time()) >= $cutoff);
        }));
        @file_put_contents(JSON_FALLBACK_PATH, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    // ---------- Zero-Bloat Auto-Cleansing ----------
    public function pruneZeroBloat(): void
    {
        if (!$this->isSqlite()) {
            return;
        }
        // Keep max 10 recent downtime logs
        $this->pdo->exec("
            DELETE FROM downtime_logs
            WHERE id NOT IN (SELECT id FROM downtime_logs ORDER BY id DESC LIMIT 10)
        ");
        // Auto-delete completed/failed commands older than 60 seconds
        $cutoff = time() - 60;
        $stmt = $this->pdo->prepare("
            DELETE FROM commands
            WHERE status != 'PENDING' AND completed_at IS NOT NULL AND completed_at < :cutoff
        ");
        $stmt->execute([':cutoff' => $cutoff]);
        // Auto-delete expired sessions
        $s2 = $this->pdo->prepare("DELETE FROM sessions WHERE expires_at < :now");
        $s2->execute([':now' => time()]);
    }

    // ---------- Live Snapshot (SINGLE ROW id=1) ----------
    public function getSnapshot(): array
    {
        if ($this->isSqlite()) {
            $row = $this->pdo->query("SELECT * FROM live_snapshot WHERE id = 1")->fetch();
            return $row ?: [];
        }
        $data = $this->loadJson();
        return $data['live_snapshot'] ?? [];
    }

    public function upsertSnapshot(array $fields): void
    {
        $current = $this->getSnapshot();
        $nowIso = gmdate('c');

        $vpsStatus = $fields['vps_status'] ?? ($current['vps_status'] ?? 'ONLINE');
        $vpsMode = $fields['vps_mode'] ?? ($current['vps_mode'] ?? 'SCHEDULED_11_20');
        $lastHeartbeat = $fields['last_heartbeat'] ?? ($current['last_heartbeat'] ?? time());
        $powerJson = array_key_exists('power_json', $fields) ? $fields['power_json'] : ($current['power_json'] ?? null);
        $accountJson = array_key_exists('account_json', $fields) ? $fields['account_json'] : ($current['account_json'] ?? null);
        $positionsJson = array_key_exists('positions_json', $fields) ? $fields['positions_json'] : ($current['positions_json'] ?? '[]');
        $symbolsJson = (array_key_exists('symbols_json', $fields) && $fields['symbols_json'] !== null)
            ? $fields['symbols_json']
            : ($current['symbols_json'] ?? '[]');
        $mt5Error = array_key_exists('mt5_error', $fields) ? $fields['mt5_error'] : ($current['mt5_error'] ?? null);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT OR REPLACE INTO live_snapshot (
                    id, vps_status, vps_mode, last_heartbeat, power_json,
                    account_json, positions_json, symbols_json, mt5_error, updated_at
                ) VALUES (1, :st, :md, :hb, :pw, :ac, :ps, :sy, :er, :up)
            ");
            $stmt->execute([
                ':st' => $vpsStatus,
                ':md' => $vpsMode,
                ':hb' => (int)$lastHeartbeat,
                ':pw' => $powerJson,
                ':ac' => $accountJson,
                ':ps' => $positionsJson,
                ':sy' => $symbolsJson,
                ':er' => $mt5Error,
                ':up' => $nowIso,
            ]);
            $this->pruneZeroBloat();
            return;
        }

        $data = $this->loadJson();
        $data['live_snapshot'] = [
            'id' => 1,
            'vps_status' => $vpsStatus,
            'vps_mode' => $vpsMode,
            'last_heartbeat' => (int)$lastHeartbeat,
            'power_json' => $powerJson,
            'account_json' => $accountJson,
            'positions_json' => $positionsJson,
            'symbols_json' => $symbolsJson,
            'mt5_error' => $mt5Error,
            'updated_at' => $nowIso,
        ];
        $this->saveJson($data);
    }

    public function setVpsMode(string $mode): void
    {
        $this->upsertSnapshot(['vps_mode' => $mode]);
    }

    // ---------- Downtime Logs (Max 10 rows) ----------
    public function syncDowntimeLogs(array $logs): void
    {
        if (empty($logs)) {
            return;
        }
        $trimmed = array_slice($logs, 0, 10);
        if ($this->isSqlite()) {
            $this->pdo->exec("DELETE FROM downtime_logs");
            $ins = $this->pdo->prepare("
                INSERT INTO downtime_logs (started_at, ended_at, duration_seconds, reason, created_at)
                VALUES (:s, :e, :d, :r, :c)
            ");
            foreach (array_reverse($trimmed) as $row) {
                $ins->execute([
                    ':s' => (string)($row['started_at'] ?? gmdate('c')),
                    ':e' => $row['ended_at'] ?? null,
                    ':d' => (int)($row['duration_seconds'] ?? 0),
                    ':r' => (string)($row['reason'] ?? 'UNKNOWN'),
                    ':c' => (string)($row['created_at'] ?? gmdate('c')),
                ]);
            }
            $this->pruneZeroBloat();
            return;
        }
        $data = $this->loadJson();
        $data['downtime_logs'] = array_reverse($trimmed);
        $this->saveJson($data);
    }

    public function recordDowntime(string $startedAt, ?string $endedAt, int $durationSeconds, string $reason): void
    {
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO downtime_logs (started_at, ended_at, duration_seconds, reason, created_at)
                VALUES (:s, :e, :d, :r, :c)
            ");
            $stmt->execute([
                ':s' => $startedAt,
                ':e' => $endedAt,
                ':d' => $durationSeconds,
                ':r' => $reason,
                ':c' => $nowIso,
            ]);
            $this->pruneZeroBloat();
            return;
        }
        $data = $this->loadJson();
        $data['seq']['downtime_logs'] = ($data['seq']['downtime_logs'] ?? 0) + 1;
        $data['downtime_logs'][] = [
            'id' => $data['seq']['downtime_logs'],
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'duration_seconds' => $durationSeconds,
            'reason' => $reason,
            'created_at' => $nowIso,
        ];
        $this->saveJson($data);
    }

    public function getDowntimeLogs(int $limit = 10): array
    {
        $limit = min(max(1, $limit), 10);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM downtime_logs ORDER BY id DESC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        $data = $this->loadJson();
        return array_slice(array_reverse($data['downtime_logs'] ?? []), 0, $limit);
    }

    // ---------- Remote Commands Queue (Auto-pruned 60s after completion) ----------
    public function enqueueCommand(string $action, array $payload = []): array
    {
        $now = time();
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO commands (action, payload_json, status, created_at)
                VALUES (:a, :p, 'PENDING', :t)
            ");
            $stmt->execute([
                ':a' => strtoupper($action),
                ':p' => json_encode($payload),
                ':t' => $now,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            $this->pruneZeroBloat();
            return ['id' => $id, 'action' => strtoupper($action), 'payload' => $payload, 'status' => 'PENDING', 'created_at' => $now];
        }
        $data = $this->loadJson();
        $data['seq']['commands'] = ($data['seq']['commands'] ?? 0) + 1;
        $cmd = [
            'id' => $data['seq']['commands'],
            'action' => strtoupper($action),
            'payload_json' => json_encode($payload),
            'status' => 'PENDING',
            'result_json' => null,
            'message' => null,
            'created_at' => $now,
            'completed_at' => null,
        ];
        $data['commands'][] = $cmd;
        $this->saveJson($data);
        return ['id' => $cmd['id'], 'action' => $cmd['action'], 'payload' => $payload, 'status' => 'PENDING', 'created_at' => $now];
    }

    public function getPendingCommands(): array
    {
        if ($this->isSqlite()) {
            $rows = $this->pdo->query("SELECT * FROM commands WHERE status = 'PENDING' ORDER BY id ASC")->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_values(array_filter($data['commands'] ?? [], fn($c) => ($c['status'] ?? '') === 'PENDING'));
        }
        return array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'action' => $r['action'],
                'payload' => $r['payload_json'] ? json_decode($r['payload_json'], true) : [],
                'status' => $r['status'],
                'created_at' => (int)$r['created_at'],
            ];
        }, $rows);
    }

    public function completeCommand(int $id, string $status, $result, string $message): bool
    {
        $now = time();
        $status = in_array(strtoupper($status), ['COMPLETED', 'FAILED'], true) ? strtoupper($status) : 'COMPLETED';
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE commands
                SET status = :st, result_json = :res, message = :msg, completed_at = :comp
                WHERE id = :id
            ");
            $stmt->execute([
                ':st' => $status,
                ':res' => json_encode($result),
                ':msg' => $message,
                ':comp' => $now,
                ':id' => $id,
            ]);
            $this->pruneZeroBloat();
            return $stmt->rowCount() > 0;
        }
        $data = $this->loadJson();
        $found = false;
        foreach ($data['commands'] as &$c) {
            if ((int)$c['id'] === $id) {
                $c['status'] = $status;
                $c['result_json'] = json_encode($result);
                $c['message'] = $message;
                $c['completed_at'] = $now;
                $found = true;
                break;
            }
        }
        $this->saveJson($data);
        return $found;
    }

    public function getCommandById(int $id): ?array
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM commands WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $r = $stmt->fetch();
        } else {
            $data = $this->loadJson();
            $r = null;
            foreach ($data['commands'] ?? [] as $c) {
                if ((int)$c['id'] === $id) {
                    $r = $c;
                    break;
                }
            }
        }
        if (!$r) {
            return null;
        }
        return [
            'id' => (int)$r['id'],
            'action' => $r['action'],
            'status' => $r['status'],
            'result' => $r['result_json'] ? json_decode($r['result_json'], true) : null,
            'message' => $r['message'],
            'created_at' => (int)$r['created_at'],
            'completed_at' => $r['completed_at'] ? (int)$r['completed_at'] : null,
        ];
    }

    // ---------- Admins & Sessions ----------
    public function findAdminByUsername(string $username): ?array
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM admins WHERE username = :u LIMIT 1");
            $stmt->execute([':u' => $username]);
            $row = $stmt->fetch();
            return $row ?: null;
        }
        $data = $this->loadJson();
        foreach ($data['admins'] ?? [] as $a) {
            if (($a['username'] ?? '') === $username) {
                return $a;
            }
        }
        return null;
    }

    public function findAdminById(int $id): ?array
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT id, username, email, role, is_active, created_at FROM admins WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            return $row ?: null;
        }
        $data = $this->loadJson();
        foreach ($data['admins'] ?? [] as $a) {
            if ((int)$a['id'] === $id) {
                unset($a['password_hash']);
                return $a;
            }
        }
        return null;
    }

    public function listAdmins(): array
    {
        if ($this->isSqlite()) {
            return $this->pdo->query("SELECT id, username, email, role, is_active, created_at FROM admins ORDER BY id ASC")->fetchAll();
        }
        $data = $this->loadJson();
        return array_map(function ($a) {
            unset($a['password_hash']);
            return $a;
        }, $data['admins'] ?? []);
    }

    public function createAdmin(string $username, string $email, string $password, string $role = 'admin', int $isActive = 1): array
    {
        $hash = hash_user_password($password);
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO admins (username, email, password_hash, role, is_active, created_at)
                VALUES (:u, :e, :p, :r, :a, :c)
            ");
            $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash, ':r' => $role, ':a' => $isActive, ':c' => $nowIso]);
            return $this->findAdminById((int)$this->pdo->lastInsertId());
        }
        $data = $this->loadJson();
        foreach ($data['admins'] as $existing) {
            if ($existing['username'] === $username) {
                throw new RuntimeException('Username already exists');
            }
        }
        $data['seq']['admins'] = ($data['seq']['admins'] ?? 1) + 1;
        $row = [
            'id' => $data['seq']['admins'],
            'username' => $username,
            'email' => $email,
            'password_hash' => $hash,
            'role' => $role,
            'is_active' => $isActive,
            'created_at' => $nowIso,
        ];
        $data['admins'][] = $row;
        $this->saveJson($data);
        unset($row['password_hash']);
        return $row;
    }

    public function updateAdmin(int $id, array $fields): ?array
    {
        if ($this->isSqlite()) {
            $sets = [];
            $params = [':id' => $id];
            if (isset($fields['username']) && $fields['username'] !== '') {
                $sets[] = 'username = :u';
                $params[':u'] = $fields['username'];
            }
            if (isset($fields['email'])) {
                $sets[] = 'email = :e';
                $params[':e'] = $fields['email'];
            }
            if (!empty($fields['password'])) {
                $sets[] = 'password_hash = :p';
                $params[':p'] = hash_user_password($fields['password']);
            }
            if (isset($fields['role'])) {
                $sets[] = 'role = :r';
                $params[':r'] = $fields['role'];
            }
            if (isset($fields['is_active'])) {
                $sets[] = 'is_active = :a';
                $params[':a'] = (int)$fields['is_active'];
            }
            if (!empty($sets)) {
                $sql = 'UPDATE admins SET ' . implode(', ', $sets) . ' WHERE id = :id';
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
            }
            return $this->findAdminById($id);
        }
        $data = $this->loadJson();
        foreach ($data['admins'] as &$a) {
            if ((int)$a['id'] === $id) {
                if (!empty($fields['username'])) $a['username'] = $fields['username'];
                if (isset($fields['email'])) $a['email'] = $fields['email'];
                if (!empty($fields['password'])) $a['password_hash'] = hash_user_password($fields['password']);
                if (isset($fields['role'])) $a['role'] = $fields['role'];
                if (isset($fields['is_active'])) $a['is_active'] = (int)$fields['is_active'];
                $this->saveJson($data);
                unset($a['password_hash']);
                return $a;
            }
        }
        return null;
    }

    public function deleteAdmin(int $id): bool
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("DELETE FROM admins WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        }
        $data = $this->loadJson();
        $before = count($data['admins']);
        $data['admins'] = array_values(array_filter($data['admins'], fn($a) => (int)$a['id'] !== $id));
        $this->saveJson($data);
        return count($data['admins']) < $before;
    }

    public function createSession(int $adminId): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $now = time();
        $exp = $now + TOKEN_TTL_SECONDS;

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("INSERT INTO sessions (token_hash, admin_id, expires_at, created_at) VALUES (:h, :a, :e, :c)");
            $stmt->execute([':h' => $hash, ':a' => $adminId, ':e' => $exp, ':c' => $now]);
            $this->pruneZeroBloat();
            return $token;
        }
        $data = $this->loadJson();
        $data['sessions'][$hash] = ['admin_id' => $adminId, 'expires_at' => $exp, 'created_at' => $now];
        $this->saveJson($data);
        return $token;
    }

    public function getAdminByToken(?string $token): ?array
    {
        if (!$token) {
            return null;
        }
        $hash = hash('sha256', $token);
        $now = time();
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT admin_id, expires_at FROM sessions WHERE token_hash = :h LIMIT 1");
            $stmt->execute([':h' => $hash]);
            $s = $stmt->fetch();
            if (!$s || (int)$s['expires_at'] < $now) {
                return null;
            }
            $admin = $this->findAdminById((int)$s['admin_id']);
            return ($admin && (int)$admin['is_active'] === 1) ? $admin : null;
        }
        $data = $this->loadJson();
        $s = $data['sessions'][$hash] ?? null;
        if (!$s || (int)$s['expires_at'] < $now) {
            return null;
        }
        $admin = $this->findAdminById((int)$s['admin_id']);
        return ($admin && (int)$admin['is_active'] === 1) ? $admin : null;
    }

    public function revokeSession(?string $token): void
    {
        if (!$token) {
            return;
        }
        $hash = hash('sha256', $token);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE token_hash = :h");
            $stmt->execute([':h' => $hash]);
            return;
        }
        $data = $this->loadJson();
        unset($data['sessions'][$hash]);
        $this->saveJson($data);
    }
}
