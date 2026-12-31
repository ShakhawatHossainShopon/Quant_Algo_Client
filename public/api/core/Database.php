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

    public function getSqliteSizeBytes(): int
    {
        if (is_file(SQLITE_PATH)) {
            $sz = (int)@filesize(SQLITE_PATH);
            $wal = SQLITE_PATH . '-wal';
            if (is_file($wal)) {
                $sz += (int)@filesize($wal);
            }
            return $sz;
        }
        return 0;
    }

    public static function bdtMonthKey(int $unixTs): string
    {
        return gmdate('Y-m', $unixTs + 21600);
    }

    public static function bdtDayKey(int $unixTs): string
    {
        return gmdate('Y-m-d', $unixTs + 21600);
    }

    public static function bdtTodayStartUnix(int $unixTs): int
    {
        $bdtTs = $unixTs + 21600;
        $bdtMidnight = gmmktime(0, 0, 0, (int)gmdate('n', $bdtTs), (int)gmdate('j', $bdtTs), (int)gmdate('Y', $bdtTs));
        return $bdtMidnight - 21600;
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
                state_code TEXT NOT NULL DEFAULT 'OFFLINE_GAP',
                vps_mode TEXT NOT NULL DEFAULT 'SCHEDULED_11_20',
                lid_state TEXT NOT NULL DEFAULT 'UNKNOWN',
                last_heartbeat INTEGER NOT NULL DEFAULT 0,
                next_wake_iso TEXT,
                power_json TEXT,
                system_health_json TEXT,
                mt5_connection_json TEXT,
                account_json TEXT,
                positions_json TEXT,
                symbols_json TEXT,
                mt5_error TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS state_intervals (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                month_key TEXT NOT NULL,
                state_type TEXT NOT NULL,
                start_unix INTEGER NOT NULL,
                end_unix INTEGER NOT NULL,
                duration_sec INTEGER NOT NULL DEFAULT 0,
                reason TEXT NOT NULL DEFAULT ''
            );
            CREATE INDEX IF NOT EXISTS idx_state_intervals_month ON state_intervals(month_key, id);

            CREATE TABLE IF NOT EXISTS monthly_archives (
                month_key TEXT PRIMARY KEY,
                active_sec INTEGER NOT NULL DEFAULT 0,
                night_sleep_sec INTEGER NOT NULL DEFAULT 0,
                power_cut_sleep_sec INTEGER NOT NULL DEFAULT 0,
                offline_gap_sec INTEGER NOT NULL DEFAULT 0,
                power_cut_count INTEGER NOT NULL DEFAULT 0,
                avg_cpu REAL,
                avg_ram REAL,
                total_kwh REAL NOT NULL DEFAULT 0,
                total_cost_bdt REAL NOT NULL DEFAULT 0,
                kwh_rate_bdt REAL NOT NULL DEFAULT 11.0,
                archived_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS energy_daily (
                day_key TEXT PRIMARY KEY,
                month_key TEXT NOT NULL,
                active_wh REAL NOT NULL DEFAULT 0,
                sleep_wh REAL NOT NULL DEFAULT 0,
                total_wh REAL NOT NULL DEFAULT 0,
                sample_watts_sum REAL NOT NULL DEFAULT 0,
                sample_count INTEGER NOT NULL DEFAULT 0
            );
            CREATE INDEX IF NOT EXISTS idx_energy_daily_month ON energy_daily(month_key);

            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS month_metrics (
                month_key TEXT PRIMARY KEY,
                cpu_sum REAL NOT NULL DEFAULT 0,
                ram_sum REAL NOT NULL DEFAULT 0,
                sample_count INTEGER NOT NULL DEFAULT 0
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

            CREATE TABLE IF NOT EXISTS risk_models (
                model_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                default_config_json TEXT NOT NULL,
                saved_config_json TEXT,
                schema_json TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS strategies (
                model_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                default_config_json TEXT NOT NULL,
                saved_config_json TEXT,
                schema_json TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS daily_drawdown_models (
                model_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                default_config_json TEXT NOT NULL,
                saved_config_json TEXT,
                schema_json TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS position_sizers (
                model_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                default_config_json TEXT NOT NULL,
                saved_config_json TEXT,
                schema_json TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS market_analysis_models (
                model_id TEXT PRIMARY KEY,
                display_name TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                default_config_json TEXT NOT NULL,
                saved_config_json TEXT,
                schema_json TEXT,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS mt5_symbols (
                name TEXT PRIMARY KEY,
                description TEXT NOT NULL DEFAULT '',
                category TEXT NOT NULL DEFAULT '',
                path TEXT NOT NULL DEFAULT '',
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS backtest_jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                run_name TEXT NOT NULL,
                symbol TEXT NOT NULL,
                timeframe TEXT NOT NULL,
                date_from TEXT NOT NULL,
                date_to TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'QUEUED',
                config_json TEXT NOT NULL,
                result_json TEXT,
                error_message TEXT,
                created_at TEXT NOT NULL,
                completed_at TEXT
            );
            CREATE INDEX IF NOT EXISTS idx_backtest_jobs_status ON backtest_jobs(status, id);

            CREATE TABLE IF NOT EXISTS algo_clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                symbol TEXT NOT NULL,
                timeframe TEXT NOT NULL,
                magic_number INTEGER NOT NULL UNIQUE,
                status TEXT NOT NULL DEFAULT 'RUNNING',
                allocated_capital REAL NOT NULL DEFAULT 0,
                config_json TEXT NOT NULL,
                telemetry_json TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );
            CREATE UNIQUE INDEX IF NOT EXISTS idx_algo_clients_active_symbol
                ON algo_clients(UPPER(symbol)) WHERE status != 'STOPPED';

            CREATE TABLE IF NOT EXISTS algo_commands (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                action TEXT NOT NULL,
                payload_json TEXT,
                status TEXT NOT NULL DEFAULT 'PENDING',
                message TEXT,
                created_at TEXT NOT NULL,
                completed_at TEXT
            );
            CREATE INDEX IF NOT EXISTS idx_algo_commands_status ON algo_commands(status, id);

            CREATE TABLE IF NOT EXISTS algo_trade_archive (
                deal_ticket INTEGER PRIMARY KEY,
                client_id INTEGER NOT NULL,
                client_name TEXT NOT NULL DEFAULT '',
                symbol TEXT NOT NULL DEFAULT '',
                timeframe TEXT NOT NULL DEFAULT '',
                direction TEXT NOT NULL DEFAULT '',
                lot REAL NOT NULL DEFAULT 0,
                pnl REAL NOT NULL,
                closed_at TEXT NOT NULL,
                archived_at TEXT NOT NULL
            );
            CREATE INDEX IF NOT EXISTS idx_algo_trade_archive_closed ON algo_trade_archive(closed_at);

            CREATE TABLE IF NOT EXISTS manual_commands (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                payload_json TEXT,
                status TEXT NOT NULL DEFAULT 'PENDING',
                message TEXT,
                result_json TEXT,
                created_at TEXT NOT NULL,
                completed_at TEXT
            );
            CREATE INDEX IF NOT EXISTS idx_manual_commands_status ON manual_commands(status, id);

            CREATE TABLE IF NOT EXISTS capital_ledger (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                entry_type TEXT NOT NULL,
                amount_usd REAL NOT NULL,
                payout_amount REAL NOT NULL DEFAULT 0,
                reinvest_amount REAL NOT NULL DEFAULT 0,
                target_department TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'CONFIRMED',
                expected_mt5_balance REAL NOT NULL DEFAULT 0,
                confirmed_at TEXT NOT NULL DEFAULT '',
                method TEXT NOT NULL DEFAULT '',
                note TEXT NOT NULL DEFAULT '',
                recorded_at TEXT NOT NULL,
                created_at TEXT NOT NULL
            );
            CREATE INDEX IF NOT EXISTS idx_capital_ledger_recorded ON capital_ledger(recorded_at DESC, id DESC);

            CREATE TABLE IF NOT EXISTS monthly_pnl_statements (
                month_key TEXT PRIMARY KEY,
                month_label TEXT NOT NULL,
                realized_pnl REAL NOT NULL DEFAULT 0,
                payouts_taken REAL NOT NULL DEFAULT 0,
                net_retained REAL NOT NULL DEFAULT 0,
                trades INTEGER NOT NULL DEFAULT 0,
                wins INTEGER NOT NULL DEFAULT 0,
                losses INTEGER NOT NULL DEFAULT 0,
                win_rate_pct REAL NOT NULL DEFAULT 0,
                algo_pnl REAL NOT NULL DEFAULT 0,
                manual_pnl REAL NOT NULL DEFAULT 0,
                investment_pnl REAL NOT NULL DEFAULT 0,
                hedge_pnl REAL NOT NULL DEFAULT 0,
                daily_json TEXT,
                archived_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS investment_commands (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                payload_json TEXT,
                status TEXT NOT NULL DEFAULT 'PENDING',
                message TEXT,
                result_json TEXT,
                created_at TEXT NOT NULL,
                completed_at TEXT
            );
            CREATE INDEX IF NOT EXISTS idx_investment_commands_status ON investment_commands(status, id);

            CREATE TABLE IF NOT EXISTS hedge_commands (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                payload_json TEXT,
                status TEXT NOT NULL DEFAULT 'PENDING',
                message TEXT,
                result_json TEXT,
                created_at TEXT NOT NULL,
                completed_at TEXT
            );
            CREATE INDEX IF NOT EXISTS idx_hedge_commands_status ON hedge_commands(status, id);
        ");

        // Safe idempotent column migration for capital_ledger
        $clCols = [];
        foreach ($this->pdo->query("PRAGMA table_info(capital_ledger)")->fetchAll() as $col) {
            $clCols[$col['name']] = true;
        }
        foreach ([
            'payout_amount' => 'REAL NOT NULL DEFAULT 0',
            'reinvest_amount' => 'REAL NOT NULL DEFAULT 0',
            'target_department' => "TEXT NOT NULL DEFAULT ''",
            'status' => "TEXT NOT NULL DEFAULT 'CONFIRMED'",
            'expected_mt5_balance' => 'REAL NOT NULL DEFAULT 0',
            'confirmed_at' => "TEXT NOT NULL DEFAULT ''",
        ] as $colName => $colDef) {
            if (!isset($clCols[$colName])) {
                $this->pdo->exec("ALTER TABLE capital_ledger ADD COLUMN {$colName} {$colDef}");
            }
        }

        // Safe idempotent column migration for existing vps.sqlite files
        $cols = [];
        foreach ($this->pdo->query("PRAGMA table_info(live_snapshot)")->fetchAll() as $col) {
            $cols[$col['name']] = true;
        }
        $migrations = [
            'state_code' => "TEXT NOT NULL DEFAULT 'ACTIVE'",
            'state_reason' => "TEXT NOT NULL DEFAULT ''",
            'lid_state' => "TEXT NOT NULL DEFAULT 'UNKNOWN'",
            'next_wake_iso' => 'TEXT',
            'system_health_json' => 'TEXT',
            'mt5_connection_json' => 'TEXT',
        ];
        foreach ($migrations as $name => $def) {
            if (!isset($cols[$name])) {
                $this->pdo->exec("ALTER TABLE live_snapshot ADD COLUMN {$name} {$def}");
            }
        }

        // Safe migration for monthly_archives energy/cost columns
        $archCols = [];
        foreach ($this->pdo->query("PRAGMA table_info(monthly_archives)")->fetchAll() as $col) {
            $archCols[$col['name']] = true;
        }
        foreach ([
            'total_kwh' => 'REAL NOT NULL DEFAULT 0',
            'total_cost_bdt' => 'REAL NOT NULL DEFAULT 0',
            'kwh_rate_bdt' => 'REAL NOT NULL DEFAULT 11.0',
        ] as $name => $def) {
            if (!isset($archCols[$name])) {
                $this->pdo->exec("ALTER TABLE monthly_archives ADD COLUMN {$name} {$def}");
            }
        }

        $nowIso = gmdate('c');
        $stmt = $this->pdo->prepare("
            INSERT OR IGNORE INTO live_snapshot (id, vps_status, state_code, vps_mode, lid_state, last_heartbeat, updated_at)
            VALUES (1, 'OFFLINE', 'OFFLINE_GAP', 'SCHEDULED_12_20', 'UNKNOWN', 0, :now)
        ");
        $stmt->execute([':now' => $nowIso]);

        $sSet = $this->pdo->prepare("INSERT OR IGNORE INTO settings (key, value, updated_at) VALUES ('kwh_rate_bdt', :v, :now)");
        $sSet->execute([':v' => (string)DEFAULT_KWH_RATE_BDT, ':now' => $nowIso]);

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
                    'state_code' => 'OFFLINE_GAP',
                    'vps_mode' => 'SCHEDULED_11_20',
                    'lid_state' => 'UNKNOWN',
                    'last_heartbeat' => 0,
                    'next_wake_iso' => null,
                    'power_json' => null,
                    'system_health_json' => null,
                    'mt5_connection_json' => null,
                    'account_json' => null,
                    'positions_json' => '[]',
                    'symbols_json' => '[]',
                    'mt5_error' => null,
                    'updated_at' => gmdate('c'),
                ],
                'state_intervals' => [],
                'monthly_archives' => [],
                'month_metrics' => [],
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
                'risk_models' => [],
                'strategies' => [],
                'daily_drawdown_models' => [],
                'position_sizers' => [],
                'mt5_symbols' => [],
                'backtest_jobs' => [],
                'algo_clients' => [],
                'algo_commands' => [],
                'manual_commands' => [],
                'investment_commands' => [],
                'hedge_commands' => [],
                'capital_ledger' => [],
                'settings' => [],
                'seq' => ['state_intervals' => 0, 'downtime_logs' => 0, 'commands' => 0, 'admins' => 1, 'backtest_jobs' => 0, 'algo_clients' => 0, 'algo_commands' => 0, 'manual_commands' => 0, 'investment_commands' => 0, 'hedge_commands' => 0, 'capital_ledger' => 0],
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
        $data['downtime_logs'] = array_slice($data['downtime_logs'] ?? [], -10);
        $cutoff = time() - 60;
        $data['commands'] = array_values(array_filter($data['commands'] ?? [], function ($c) use ($cutoff) {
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
        $this->pdo->exec("
            DELETE FROM downtime_logs
            WHERE id NOT IN (SELECT id FROM downtime_logs ORDER BY id DESC LIMIT 10)
        ");
        $cutoff = time() - 60;
        $stmt = $this->pdo->prepare("
            DELETE FROM commands
            WHERE status != 'PENDING' AND completed_at IS NOT NULL AND completed_at < :cutoff
        ");
        $stmt->execute([':cutoff' => $cutoff]);
        $s2 = $this->pdo->prepare("DELETE FROM sessions WHERE expires_at < :now");
        $s2->execute([':now' => time()]);
    }

    // ---------- Monthly State Intervals & Automatic Static Month Rollover ----------
    public function rolloverOldMonths(string $currentMonthKey): void
    {
        if (!$this->isSqlite()) {
            return;
        }
        $stmt = $this->pdo->prepare("
            SELECT DISTINCT month_key FROM (
                SELECT month_key FROM state_intervals WHERE month_key < :cur1
                UNION
                SELECT month_key FROM energy_daily WHERE month_key < :cur2
            ) ORDER BY month_key ASC
        ");
        $stmt->execute([':cur1' => $currentMonthKey, ':cur2' => $currentMonthKey]);
        $oldMonths = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($oldMonths)) {
            return;
        }

        $nowIso = gmdate('c');
        $rateBdt = $this->getKwhRateBdt();
        foreach ($oldMonths as $mk) {
            $agg = $this->pdo->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN state_type = 'ACTIVE' THEN duration_sec ELSE 0 END), 0) AS active_sec,
                    COALESCE(SUM(CASE WHEN state_type = 'NIGHT_SLEEP' THEN duration_sec ELSE 0 END), 0) AS night_sleep_sec,
                    COALESCE(SUM(CASE WHEN state_type = 'POWER_CUT_SLEEP' THEN duration_sec ELSE 0 END), 0) AS power_cut_sleep_sec,
                    COALESCE(SUM(CASE WHEN state_type = 'OFFLINE_GAP' THEN duration_sec ELSE 0 END), 0) AS offline_gap_sec,
                    COALESCE(SUM(CASE WHEN state_type = 'POWER_CUT_SLEEP' THEN 1 ELSE 0 END), 0) AS power_cut_count
                FROM state_intervals
                WHERE month_key = :mk
            ");
            $agg->execute([':mk' => $mk]);
            $row = $agg->fetch() ?: [];

            $mStmt = $this->pdo->prepare("SELECT cpu_sum, ram_sum, sample_count FROM month_metrics WHERE month_key = :mk");
            $mStmt->execute([':mk' => $mk]);
            $mRow = $mStmt->fetch();
            $avgCpu = ($mRow && (int)$mRow['sample_count'] > 0) ? round(((float)$mRow['cpu_sum']) / (int)$mRow['sample_count'], 1) : null;
            $avgRam = ($mRow && (int)$mRow['sample_count'] > 0) ? round(((float)$mRow['ram_sum']) / (int)$mRow['sample_count'], 1) : null;

            $eStmt = $this->pdo->prepare("SELECT COALESCE(SUM(total_wh), 0) AS sum_wh FROM energy_daily WHERE month_key = :mk");
            $eStmt->execute([':mk' => $mk]);
            $sumWh = (float)($eStmt->fetchColumn() ?: 0);
            $totalKwh = round($sumWh / 1000.0, 3);
            $totalCostBdt = round($totalKwh * $rateBdt, 2);

            $ins = $this->pdo->prepare("
                INSERT OR REPLACE INTO monthly_archives (
                    month_key, active_sec, night_sleep_sec, power_cut_sleep_sec,
                    offline_gap_sec, power_cut_count, avg_cpu, avg_ram,
                    total_kwh, total_cost_bdt, kwh_rate_bdt, archived_at
                ) VALUES (:mk, :act, :ns, :pc, :og, :pcc, :cpu, :ram, :kwh, :cost, :rate, :at)
            ");
            $ins->execute([
                ':mk' => $mk,
                ':act' => (int)($row['active_sec'] ?? 0),
                ':ns' => (int)($row['night_sleep_sec'] ?? 0),
                ':pc' => (int)($row['power_cut_sleep_sec'] ?? 0),
                ':og' => (int)($row['offline_gap_sec'] ?? 0),
                ':pcc' => (int)($row['power_cut_count'] ?? 0),
                ':cpu' => $avgCpu,
                ':ram' => $avgRam,
                ':kwh' => $totalKwh,
                ':cost' => $totalCostBdt,
                ':rate' => $rateBdt,
                ':at' => $nowIso,
            ]);

            // Permanently prune raw state intervals, daily energy & temp accumulators from archived month
            $del = $this->pdo->prepare("DELETE FROM state_intervals WHERE month_key = :mk");
            $del->execute([':mk' => $mk]);
            $delE = $this->pdo->prepare("DELETE FROM energy_daily WHERE month_key = :mk");
            $delE->execute([':mk' => $mk]);
            $delM = $this->pdo->prepare("DELETE FROM month_metrics WHERE month_key = :mk");
            $delM->execute([':mk' => $mk]);
        }

        // Also prune downtime logs strictly from prior BDT months so monthly view stays 100% current-month scoped
        $parts = explode('-', $currentMonthKey);
        if (count($parts) === 2) {
            $curStartIso = gmdate('c', gmmktime(0, 0, 0, (int)$parts[1], 1, (int)$parts[0]) - 21600);
            $delD = $this->pdo->prepare("DELETE FROM downtime_logs WHERE started_at < :cutoff");
            $delD->execute([':cutoff' => $curStartIso]);
        }
    }

    public function ensureMonthlyRollover(int $nowUnix): void
    {
        if (!$this->isSqlite()) {
            return;
        }
        $this->rolloverOldMonths(self::bdtMonthKey($nowUnix));
    }

    public function recordStateHeartbeat(
        int $nowUnix,
        string $stateType,
        ?float $cpuPercent = null,
        ?float $ramPercent = null,
        string $reason = ''
    ): void {
        $validTypes = ['ACTIVE', 'TRYING_ACTIVE', 'NIGHT_SLEEP', 'POWER_CUT_SLEEP', 'OFFLINE_GAP'];
        $stateType = in_array($stateType, $validTypes, true) ? $stateType : 'ACTIVE';
        $curMonth = self::bdtMonthKey($nowUnix);

        if (!$this->isSqlite()) {
            return;
        }

        // 1. Archive & purge any previous finished months
        $this->rolloverOldMonths($curMonth);

        // 2. Accumulate lightweight CPU/RAM running average for current month
        if ($cpuPercent !== null && $ramPercent !== null) {
            $mUp = $this->pdo->prepare("
                INSERT INTO month_metrics (month_key, cpu_sum, ram_sum, sample_count)
                VALUES (:mk, :cpu, :ram, 1)
                ON CONFLICT(month_key) DO UPDATE SET
                    cpu_sum = cpu_sum + excluded.cpu_sum,
                    ram_sum = ram_sum + excluded.ram_sum,
                    sample_count = sample_count + 1
            ");
            $mUp->execute([':mk' => $curMonth, ':cpu' => $cpuPercent, ':ram' => $ramPercent]);
        }

        // 3. Extend open interval IN PLACE (zero bloat!) or insert transition/gap row
        $last = $this->pdo->query("SELECT * FROM state_intervals ORDER BY id DESC LIMIT 1")->fetch();
        if (!$last) {
            $this->insertStateInterval($curMonth, $stateType, $nowUnix, $nowUnix, 0, $reason ?: $stateType);
            return;
        }

        $lastId = (int)$last['id'];
        $lastMonth = (string)$last['month_key'];
        $lastType = (string)$last['state_type'];
        $lastStart = (int)$last['start_unix'];
        $lastEnd = (int)$last['end_unix'];
        $gap = max(0, $nowUnix - $lastEnd);

        if ($gap > 30) {
            // Classify the gap accurately with human-readable cause
            if ($lastType === 'NIGHT_SLEEP') {
                $gapType = 'NIGHT_SLEEP';
                $gapReason = 'Scheduled Night Sleep (10 PM - 10 AM BDT)';
            } elseif ($lastType === 'POWER_CUT_SLEEP') {
                $gapType = 'POWER_CUT_SLEEP';
                $gapReason = 'AC Power Cut (Battery S3 Sleep)';
            } elseif ($gap <= 90) {
                $gapType = 'OFFLINE_GAP';
                $gapReason = 'Brief Sentinel Restart or Wi-Fi Flicker';
            } else {
                $gapType = 'OFFLINE_GAP';
                $gapReason = 'Wi-Fi / Internet Drop or Unexpected Shutdown';
            }

            if ($lastType === $gapType && $lastMonth === $curMonth) {
                $this->extendStateInterval($lastId, $nowUnix, max(0, $nowUnix - $lastStart), $gapReason);
            } else {
                $this->insertStateInterval($curMonth, $gapType, $lastEnd, $nowUnix, $gap, $gapReason);
            }

            if ($stateType !== $gapType) {
                $this->insertStateInterval($curMonth, $stateType, $nowUnix, $nowUnix, 0, $reason ?: $stateType);
            }
            return;
        }

        // Normal 3s heartbeat (gap <= 30s): extend in-place if same state & same month
        if ($lastType === $stateType && $lastMonth === $curMonth) {
            $this->extendStateInterval($lastId, $nowUnix, max(0, $nowUnix - $lastStart), $reason ?: (string)$last['reason']);
        } else {
            $this->insertStateInterval($curMonth, $stateType, $nowUnix, $nowUnix, 0, $reason ?: $stateType);
        }
    }

    private function insertStateInterval(
        string $monthKey,
        string $stateType,
        int $startUnix,
        int $endUnix,
        int $durationSec,
        string $reason
    ): void {
        $stmt = $this->pdo->prepare("
            INSERT INTO state_intervals (month_key, state_type, start_unix, end_unix, duration_sec, reason)
            VALUES (:mk, :st, :s, :e, :d, :r)
        ");
        $stmt->execute([
            ':mk' => $monthKey,
            ':st' => $stateType,
            ':s' => $startUnix,
            ':e' => $endUnix,
            ':d' => max(0, $durationSec),
            ':r' => $reason,
        ]);
    }

    private function extendStateInterval(int $id, int $endUnix, int $durationSec, ?string $reason = null): void
    {
        if ($reason !== null && $reason !== '') {
            $stmt = $this->pdo->prepare("
                UPDATE state_intervals SET end_unix = :e, duration_sec = :d, reason = :r WHERE id = :id
            ");
            $stmt->execute([':e' => $endUnix, ':d' => max(0, $durationSec), ':r' => $reason, ':id' => $id]);
            return;
        }
        $stmt = $this->pdo->prepare("
            UPDATE state_intervals SET end_unix = :e, duration_sec = :d WHERE id = :id
        ");
        $stmt->execute([':e' => $endUnix, ':d' => max(0, $durationSec), ':id' => $id]);
    }

    public function getCurrentMonthIntervals(string $monthKey): array
    {
        if (!$this->isSqlite()) {
            return [];
        }
        $stmt = $this->pdo->prepare("SELECT * FROM state_intervals WHERE month_key = :mk ORDER BY id ASC");
        $stmt->execute([':mk' => $monthKey]);
        return $stmt->fetchAll();
    }

    public function getRecentStateEvents(string $monthKey, int $limit = 15): array
    {
        if (!$this->isSqlite()) {
            return [];
        }
        $stmt = $this->pdo->prepare("SELECT * FROM state_intervals WHERE month_key = :mk ORDER BY id DESC LIMIT :lim");
        $stmt->bindValue(':mk', $monthKey, PDO::PARAM_STR);
        $stmt->bindValue(':lim', min(max(1, $limit), 30), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getMonthlyArchives(): array
    {
        if (!$this->isSqlite()) {
            return [];
        }
        return $this->pdo->query("SELECT * FROM monthly_archives ORDER BY month_key DESC")->fetchAll();
    }

    // ---------- Settings & Daily Energy Ledger (Zero-Bloat, Current Month Only) ----------
    public function getKwhRateBdt(): float
    {
        if (!$this->isSqlite()) {
            return DEFAULT_KWH_RATE_BDT;
        }
        $stmt = $this->pdo->prepare("SELECT value FROM settings WHERE key = 'kwh_rate_bdt' LIMIT 1");
        $stmt->execute();
        $v = $stmt->fetchColumn();
        $rate = ($v !== false) ? (float)$v : DEFAULT_KWH_RATE_BDT;
        return ($rate > 0 && $rate <= 500) ? round($rate, 2) : DEFAULT_KWH_RATE_BDT;
    }

    public function setKwhRateBdt(float $rate): float
    {
        $clean = round($rate, 2);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO settings (key, value, updated_at) VALUES ('kwh_rate_bdt', :v, :now)
                ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at
            ");
            $stmt->execute([':v' => (string)$clean, ':now' => gmdate('c')]);
        }
        return $clean;
    }

    public function recordEnergySample(int $nowUnix, int $dtSec, float $watts, bool $isNightSleep = false): void
    {
        if (!$this->isSqlite() || $dtSec <= 0 || $watts < 0) {
            return;
        }
        $dayKey = self::bdtDayKey($nowUnix);
        $monthKey = self::bdtMonthKey($nowUnix);
        $deltaWh = ($watts * $dtSec) / 3600.0;
        $activeWh = $isNightSleep ? 0.0 : $deltaWh;
        $sleepWh = $isNightSleep ? $deltaWh : 0.0;

        $stmt = $this->pdo->prepare("
            INSERT INTO energy_daily (day_key, month_key, active_wh, sleep_wh, total_wh, sample_watts_sum, sample_count)
            VALUES (:dk, :mk, :awh, :swh, :twh, :w, 1)
            ON CONFLICT(day_key) DO UPDATE SET
                active_wh = active_wh + excluded.active_wh,
                sleep_wh = sleep_wh + excluded.sleep_wh,
                total_wh = total_wh + excluded.total_wh,
                sample_watts_sum = sample_watts_sum + excluded.sample_watts_sum,
                sample_count = sample_count + 1
        ");
        $stmt->execute([
            ':dk' => $dayKey,
            ':mk' => $monthKey,
            ':awh' => $activeWh,
            ':swh' => $sleepWh,
            ':twh' => $deltaWh,
            ':w' => $watts,
        ]);
    }

    public function getEnergySummary(int $nowUnix): array
    {
        $rate = $this->getKwhRateBdt();
        $todayKey = self::bdtDayKey($nowUnix);
        $weekStartKey = self::bdtDayKey($nowUnix - (6 * 86400));
        $monthKey = self::bdtMonthKey($nowUnix);

        $todayWh = 0.0;
        $weekWh = 0.0;
        $monthWh = 0.0;
        $win30Wh = 0.0;
        $first30DayKey = '';
        $win30StartKey = self::bdtDayKey($nowUnix - (29 * 86400));

        if ($this->isSqlite()) {
            $s1 = $this->pdo->prepare("SELECT COALESCE(total_wh, 0) FROM energy_daily WHERE day_key = :dk");
            $s1->execute([':dk' => $todayKey]);
            $todayWh = (float)($s1->fetchColumn() ?: 0);

            $s2 = $this->pdo->prepare("SELECT COALESCE(SUM(total_wh), 0) FROM energy_daily WHERE day_key >= :wk AND day_key <= :tk");
            $s2->execute([':wk' => $weekStartKey, ':tk' => $todayKey]);
            $weekWh = (float)($s2->fetchColumn() ?: 0);

            $s3 = $this->pdo->prepare("SELECT COALESCE(SUM(total_wh), 0) FROM energy_daily WHERE month_key = :mk");
            $s3->execute([':mk' => $monthKey]);
            $monthWh = (float)($s3->fetchColumn() ?: 0);

            $s4 = $this->pdo->prepare("SELECT COALESCE(SUM(total_wh), 0) AS sum_wh, MIN(day_key) AS first_dk FROM energy_daily WHERE day_key >= :sk AND day_key <= :tk AND total_wh > 0");
            $s4->execute([':sk' => $win30StartKey, ':tk' => $todayKey]);
            $r4 = $s4->fetch(PDO::FETCH_ASSOC);
            if (is_array($r4)) {
                $win30Wh = (float)($r4['sum_wh'] ?? 0);
                $first30DayKey = (string)($r4['first_dk'] ?? '');
            }
        }

        $todayKwh = round($todayWh / 1000.0, 3);
        $weekKwh = round($weekWh / 1000.0, 3);
        $monthKwh = round($monthWh / 1000.0, 3);

        // 30-day rolling average prediction (continuous across month resets)
        $trackedDays30 = 0.0;
        $dailyAvgKwh = 0.0;
        $pred30Kwh = 0.0;
        if ($win30Wh > 0.0 && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $first30DayKey, $fm)) {
            $firstStartUnix = gmmktime(0, 0, 0, (int)$fm[2], (int)$fm[3], (int)$fm[1]) - 21600;
            $spanDays = ($nowUnix - $firstStartUnix) / 86400.0;
            $trackedDays30 = max(1.0 / 24.0, min(30.0, $spanDays));
            $dailyAvgKwh = ($win30Wh / 1000.0) / $trackedDays30;
            $pred30Kwh = round($dailyAvgKwh * 30.0, 2);
        }

        return [
            'kwh_rate_bdt' => $rate,
            'today' => [
                'kwh' => $todayKwh,
                'cost_bdt' => round($todayKwh * $rate, 2),
            ],
            'this_week' => [
                'kwh' => $weekKwh,
                'cost_bdt' => round($weekKwh * $rate, 2),
            ],
            'this_month' => [
                'month_key' => $monthKey,
                'kwh' => $monthKwh,
                'cost_bdt' => round($monthKwh * $rate, 2),
            ],
            'prediction_30d' => [
                'kwh' => $pred30Kwh,
                'cost_bdt' => round($pred30Kwh * $rate, 2),
                'daily_avg_kwh' => round($dailyAvgKwh, 3),
                'tracked_days' => round($trackedDays30, 1),
            ],
        ];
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
        $stateCode = $fields['state_code'] ?? ($current['state_code'] ?? 'ACTIVE');
        $stateReason = array_key_exists('state_reason', $fields) ? (string)$fields['state_reason'] : (string)($current['state_reason'] ?? '');
        $vpsMode = $fields['vps_mode'] ?? ($current['vps_mode'] ?? 'SCHEDULED_10_22');
        $lidState = $fields['lid_state'] ?? ($current['lid_state'] ?? 'UNKNOWN');
        $lastHeartbeat = $fields['last_heartbeat'] ?? ($current['last_heartbeat'] ?? time());
        $nextWakeIso = array_key_exists('next_wake_iso', $fields) ? $fields['next_wake_iso'] : ($current['next_wake_iso'] ?? null);
        $powerJson = array_key_exists('power_json', $fields) ? $fields['power_json'] : ($current['power_json'] ?? null);
        $sysHealthJson = array_key_exists('system_health_json', $fields) ? $fields['system_health_json'] : ($current['system_health_json'] ?? null);
        $mt5ConnJson = array_key_exists('mt5_connection_json', $fields) ? $fields['mt5_connection_json'] : ($current['mt5_connection_json'] ?? null);
        $accountJson = array_key_exists('account_json', $fields) ? $fields['account_json'] : ($current['account_json'] ?? null);
        $positionsJson = array_key_exists('positions_json', $fields) ? $fields['positions_json'] : ($current['positions_json'] ?? '[]');
        $symbolsJson = (array_key_exists('symbols_json', $fields) && $fields['symbols_json'] !== null)
            ? $fields['symbols_json']
            : ($current['symbols_json'] ?? '[]');
        $mt5Error = array_key_exists('mt5_error', $fields) ? $fields['mt5_error'] : ($current['mt5_error'] ?? null);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT OR REPLACE INTO live_snapshot (
                    id, vps_status, state_code, state_reason, vps_mode, lid_state, last_heartbeat, next_wake_iso,
                    power_json, system_health_json, mt5_connection_json,
                    account_json, positions_json, symbols_json, mt5_error, updated_at
                ) VALUES (1, :st, :sc, :sr, :md, :lid, :hb, :nw, :pw, :sh, :mc, :ac, :ps, :sy, :er, :up)
            ");
            $stmt->execute([
                ':st' => $vpsStatus,
                ':sc' => $stateCode,
                ':sr' => $stateReason,
                ':md' => $vpsMode,
                ':lid' => $lidState,
                ':hb' => (int)$lastHeartbeat,
                ':nw' => $nextWakeIso,
                ':pw' => $powerJson,
                ':sh' => $sysHealthJson,
                ':mc' => $mt5ConnJson,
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
            'state_code' => $stateCode,
            'vps_mode' => $vpsMode,
            'lid_state' => $lidState,
            'last_heartbeat' => (int)$lastHeartbeat,
            'next_wake_iso' => $nextWakeIso,
            'power_json' => $powerJson,
            'system_health_json' => $sysHealthJson,
            'mt5_connection_json' => $mt5ConnJson,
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

    // ---------- Risk Models Registry (Synced from Laptop VPS, Preserving Custom Configs) ----------
    private function formatRiskModelRow(array $row): array
    {
        $defaultCfg = !empty($row['default_config_json']) ? json_decode((string)$row['default_config_json'], true) : [];
        $savedCfg = !empty($row['saved_config_json']) ? json_decode((string)$row['saved_config_json'], true) : null;
        $schema = !empty($row['schema_json']) ? json_decode((string)$row['schema_json'], true) : null;
        if (!is_array($defaultCfg)) {
            $defaultCfg = [];
        }
        if (!is_array($savedCfg)) {
            $savedCfg = null;
        }
        return [
            'model_id' => (string)$row['model_id'],
            'display_name' => (string)$row['display_name'],
            'description' => (string)($row['description'] ?? ''),
            'default_config' => $defaultCfg,
            'saved_config' => $savedCfg ?? $defaultCfg,
            'has_custom_config' => $savedCfg !== null,
            'config_schema' => is_array($schema) ? $schema : null,
            'updated_at' => (string)($row['updated_at'] ?? ''),
        ];
    }

    public function upsertRiskModels(array $models): void
    {
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO risk_models (
                    model_id, display_name, description, default_config_json, saved_config_json, schema_json, updated_at
                ) VALUES (:id, :name, :desc, :def, NULL, :schema, :up)
                ON CONFLICT(model_id) DO UPDATE SET
                    display_name = excluded.display_name,
                    description = excluded.description,
                    default_config_json = excluded.default_config_json,
                    schema_json = excluded.schema_json,
                    updated_at = excluded.updated_at
            ");
            foreach ($models as $m) {
                if (!is_array($m)) {
                    continue;
                }
                $modelId = trim((string)($m['model_id'] ?? ''));
                if ($modelId === '') {
                    continue;
                }
                $displayName = trim((string)($m['display_name'] ?? $modelId));
                $description = (string)($m['description'] ?? '');
                $defJson = json_encode($m['default_config'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $schemaJson = array_key_exists('config_schema', $m) && $m['config_schema'] !== null
                    ? json_encode($m['config_schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null;
                $stmt->execute([
                    ':id' => $modelId,
                    ':name' => $displayName,
                    ':desc' => $description,
                    ':def' => $defJson,
                    ':schema' => $schemaJson,
                    ':up' => $nowIso,
                ]);
            }
            return;
        }

        $data = $this->loadJson();
        if (!isset($data['risk_models']) || !is_array($data['risk_models'])) {
            $data['risk_models'] = [];
        }
        foreach ($models as $m) {
            if (!is_array($m)) {
                continue;
            }
            $modelId = trim((string)($m['model_id'] ?? ''));
            if ($modelId === '') {
                continue;
            }
            $existingSaved = $data['risk_models'][$modelId]['saved_config_json'] ?? null;
            $data['risk_models'][$modelId] = [
                'model_id' => $modelId,
                'display_name' => trim((string)($m['display_name'] ?? $modelId)),
                'description' => (string)($m['description'] ?? ''),
                'default_config_json' => json_encode($m['default_config'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'saved_config_json' => $existingSaved,
                'schema_json' => array_key_exists('config_schema', $m) && $m['config_schema'] !== null
                    ? json_encode($m['config_schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null,
                'updated_at' => $nowIso,
            ];
        }
        $this->saveJson($data);
    }

    public function listRiskModels(): array
    {
        if ($this->isSqlite()) {
            $rows = $this->pdo->query("SELECT * FROM risk_models ORDER BY display_name ASC, model_id ASC")->fetchAll();
            return array_map(fn($r) => $this->formatRiskModelRow($r), $rows);
        }
        $data = $this->loadJson();
        $rows = array_values($data['risk_models'] ?? []);
        usort($rows, fn($a, $b) => strcmp((string)($a['display_name'] ?? ''), (string)($b['display_name'] ?? '')));
        return array_map(fn($r) => $this->formatRiskModelRow($r), $rows);
    }

    public function getRiskModelById(string $modelId): ?array
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM risk_models WHERE model_id = :id LIMIT 1");
            $stmt->execute([':id' => $modelId]);
            $row = $stmt->fetch();
            return $row ? $this->formatRiskModelRow($row) : null;
        }
        $data = $this->loadJson();
        $row = $data['risk_models'][$modelId] ?? null;
        return is_array($row) ? $this->formatRiskModelRow($row) : null;
    }

    public function saveRiskModelConfig(string $modelId, ?array $config, bool $reset = false): ?array
    {
        $nowIso = gmdate('c');
        $savedJson = $reset ? null : json_encode($config ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE risk_models
                SET saved_config_json = :cfg, updated_at = :up
                WHERE model_id = :id
            ");
            $stmt->execute([
                ':cfg' => $savedJson,
                ':up' => $nowIso,
                ':id' => $modelId,
            ]);
            if ($stmt->rowCount() === 0 && $this->getRiskModelById($modelId) === null) {
                return null;
            }
            return $this->getRiskModelById($modelId);
        }

        $data = $this->loadJson();
        if (!isset($data['risk_models'][$modelId])) {
            return null;
        }
        $data['risk_models'][$modelId]['saved_config_json'] = $savedJson;
        $data['risk_models'][$modelId]['updated_at'] = $nowIso;
        $this->saveJson($data);
        return $this->formatRiskModelRow($data['risk_models'][$modelId]);
    }

    // ---------- Generic Quant Module Registry Helpers (Strategies, Daily Drawdown, Position Sizers) ----------
    private function assertAllowedRegistryTable(string $table): string
    {
        $allowed = ['risk_models', 'strategies', 'daily_drawdown_models', 'position_sizers', 'market_analysis_models'];
        if (!in_array($table, $allowed, true)) {
            throw new InvalidArgumentException("Invalid registry table: {$table}");
        }
        return $table;
    }

    public function pruneRegistryModels(string $table, array $activeModels): void
    {
        $tbl = $this->assertAllowedRegistryTable($table);
        $ids = [];
        foreach ($activeModels as $m) {
            if (is_array($m) && !empty($m['model_id'])) {
                $ids[] = trim((string)$m['model_id']);
            }
        }
        if (empty($ids)) {
            return;
        }
        if ($this->isSqlite()) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->pdo->prepare("DELETE FROM {$tbl} WHERE model_id NOT IN ({$placeholders})");
            $stmt->execute($ids);
            return;
        }
        $data = $this->loadJson();
        if (!isset($data[$tbl]) || !is_array($data[$tbl])) {
            return;
        }
        $keep = array_flip($ids);
        $data[$tbl] = array_filter($data[$tbl], fn($k) => isset($keep[$k]), ARRAY_FILTER_USE_KEY);
        $this->saveJson($data);
    }

    public function upsertRegistryModels(string $table, array $models): void
    {
        $tbl = $this->assertAllowedRegistryTable($table);
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO {$tbl} (
                    model_id, display_name, description, default_config_json, saved_config_json, schema_json, updated_at
                ) VALUES (:id, :name, :desc, :def, NULL, :schema, :up)
                ON CONFLICT(model_id) DO UPDATE SET
                    display_name = excluded.display_name,
                    description = excluded.description,
                    default_config_json = excluded.default_config_json,
                    schema_json = excluded.schema_json,
                    updated_at = excluded.updated_at
            ");
            foreach ($models as $m) {
                if (!is_array($m)) {
                    continue;
                }
                $modelId = trim((string)($m['model_id'] ?? ''));
                if ($modelId === '') {
                    continue;
                }
                $displayName = trim((string)($m['display_name'] ?? $modelId));
                $description = (string)($m['description'] ?? '');
                $defJson = json_encode($m['default_config'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $schemaJson = array_key_exists('config_schema', $m) && $m['config_schema'] !== null
                    ? json_encode($m['config_schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null;
                $stmt->execute([
                    ':id' => $modelId,
                    ':name' => $displayName,
                    ':desc' => $description,
                    ':def' => $defJson,
                    ':schema' => $schemaJson,
                    ':up' => $nowIso,
                ]);
            }
            return;
        }

        $data = $this->loadJson();
        if (!isset($data[$tbl]) || !is_array($data[$tbl])) {
            $data[$tbl] = [];
        }
        foreach ($models as $m) {
            if (!is_array($m)) {
                continue;
            }
            $modelId = trim((string)($m['model_id'] ?? ''));
            if ($modelId === '') {
                continue;
            }
            $existingSaved = $data[$tbl][$modelId]['saved_config_json'] ?? null;
            $data[$tbl][$modelId] = [
                'model_id' => $modelId,
                'display_name' => trim((string)($m['display_name'] ?? $modelId)),
                'description' => (string)($m['description'] ?? ''),
                'default_config_json' => json_encode($m['default_config'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'saved_config_json' => $existingSaved,
                'schema_json' => array_key_exists('config_schema', $m) && $m['config_schema'] !== null
                    ? json_encode($m['config_schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null,
                'updated_at' => $nowIso,
            ];
        }
        $this->saveJson($data);
    }

    public function listRegistryModels(string $table): array
    {
        $tbl = $this->assertAllowedRegistryTable($table);
        if ($this->isSqlite()) {
            $rows = $this->pdo->query("SELECT * FROM {$tbl} ORDER BY display_name ASC, model_id ASC")->fetchAll();
            return array_map(fn($r) => $this->formatRiskModelRow($r), $rows);
        }
        $data = $this->loadJson();
        $rows = array_values($data[$tbl] ?? []);
        usort($rows, fn($a, $b) => strcmp((string)($a['display_name'] ?? ''), (string)($b['display_name'] ?? '')));
        return array_map(fn($r) => $this->formatRiskModelRow($r), $rows);
    }

    public function getRegistryModelById(string $table, string $modelId): ?array
    {
        $tbl = $this->assertAllowedRegistryTable($table);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM {$tbl} WHERE model_id = :id LIMIT 1");
            $stmt->execute([':id' => $modelId]);
            $row = $stmt->fetch();
            return $row ? $this->formatRiskModelRow($row) : null;
        }
        $data = $this->loadJson();
        $row = $data[$tbl][$modelId] ?? null;
        return is_array($row) ? $this->formatRiskModelRow($row) : null;
    }

    public function saveRegistryModelConfig(string $table, string $modelId, ?array $config, bool $reset = false): ?array
    {
        $tbl = $this->assertAllowedRegistryTable($table);
        $nowIso = gmdate('c');
        $savedJson = $reset ? null : json_encode($config ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE {$tbl}
                SET saved_config_json = :cfg, updated_at = :up
                WHERE model_id = :id
            ");
            $stmt->execute([
                ':cfg' => $savedJson,
                ':up' => $nowIso,
                ':id' => $modelId,
            ]);
            if ($stmt->rowCount() === 0 && $this->getRegistryModelById($tbl, $modelId) === null) {
                return null;
            }
            return $this->getRegistryModelById($tbl, $modelId);
        }

        $data = $this->loadJson();
        if (!isset($data[$tbl][$modelId])) {
            return null;
        }
        $data[$tbl][$modelId]['saved_config_json'] = $savedJson;
        $data[$tbl][$modelId]['updated_at'] = $nowIso;
        $this->saveJson($data);
        return $this->formatRiskModelRow($data[$tbl][$modelId]);
    }

    // ---------- MT5 Symbols Catalog (Synced every 5 min from Laptop VPS) ----------
    public function upsertMt5Symbols(array $symbols): void
    {
        if (empty($symbols)) {
            return;
        }
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO mt5_symbols (name, description, category, path, updated_at)
                VALUES (:n, :d, :c, :p, :u)
                ON CONFLICT(name) DO UPDATE SET
                    description = excluded.description,
                    category = excluded.category,
                    path = excluded.path,
                    updated_at = excluded.updated_at
            ");
            foreach ($symbols as $s) {
                if (!is_array($s)) {
                    continue;
                }
                $name = trim((string)($s['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $stmt->execute([
                    ':n' => $name,
                    ':d' => (string)($s['description'] ?? ''),
                    ':c' => (string)($s['category'] ?? ''),
                    ':p' => (string)($s['path'] ?? ''),
                    ':u' => $nowIso,
                ]);
            }
            return;
        }
        $data = $this->loadJson();
        $map = [];
        foreach ($symbols as $s) {
            if (!is_array($s) || empty($s['name'])) {
                continue;
            }
            $name = trim((string)$s['name']);
            $map[$name] = [
                'name' => $name,
                'description' => (string)($s['description'] ?? ''),
                'category' => (string)($s['category'] ?? ''),
                'path' => (string)($s['path'] ?? ''),
                'updated_at' => $nowIso,
            ];
        }
        $data['mt5_symbols'] = array_values($map);
        $this->saveJson($data);
    }

    public function searchMt5Symbols(string $q = '', int $limit = 150): array
    {
        $limit = min(max(1, $limit), 200);
        $qTrim = trim($q);
        if ($this->isSqlite()) {
            if ($qTrim !== '') {
                $like = '%' . $qTrim . '%';
                $stmt = $this->pdo->prepare("
                    SELECT name, description, category, path, updated_at
                    FROM mt5_symbols
                    WHERE name LIKE :q1 OR description LIKE :q2 OR category LIKE :q3
                    ORDER BY
                        CASE WHEN UPPER(name) LIKE UPPER(:prefix) THEN 0 ELSE 1 END,
                        name ASC
                    LIMIT :lim
                ");
                $stmt->bindValue(':q1', $like, PDO::PARAM_STR);
                $stmt->bindValue(':q2', $like, PDO::PARAM_STR);
                $stmt->bindValue(':q3', $like, PDO::PARAM_STR);
                $stmt->bindValue(':prefix', $qTrim . '%', PDO::PARAM_STR);
                $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            }
            $stmt = $this->pdo->prepare("
                SELECT name, description, category, path, updated_at
                FROM mt5_symbols
                ORDER BY
                    CASE
                        WHEN UPPER(name) LIKE 'BTCUSD%' THEN 0
                        WHEN UPPER(name) LIKE 'ETHUSD%' THEN 1
                        WHEN UPPER(name) LIKE 'EURUSD%' THEN 2
                        WHEN UPPER(name) LIKE 'GBPUSD%' THEN 3
                        WHEN UPPER(name) LIKE 'USDJPY%' THEN 4
                        WHEN category = 'Crypto' THEN 10
                        WHEN category = 'Forex' THEN 20
                        WHEN category = 'Indices' THEN 30
                        WHEN category = 'Metals' THEN 40
                        ELSE 50
                    END,
                    name ASC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        $data = $this->loadJson();
        $rows = $data['mt5_symbols'] ?? [];
        if ($qTrim !== '') {
            $ql = strtolower($qTrim);
            $rows = array_values(array_filter($rows, fn($r) =>
                str_contains(strtolower((string)($r['name'] ?? '')), $ql)
                || str_contains(strtolower((string)($r['description'] ?? '')), $ql)
                || str_contains(strtolower((string)($r['category'] ?? '')), $ql)
            ));
        }
        return array_slice($rows, 0, $limit);
    }

    // ---------- Backtest Jobs Queue & History (Auto-pruned to latest 30 runs) ----------
    private function formatBacktestJobRow(array $row, bool $includeFullResult = false): array
    {
        $config = !empty($row['config_json']) ? json_decode((string)$row['config_json'], true) : [];
        $result = !empty($row['result_json']) ? json_decode((string)$row['result_json'], true) : null;
        $cfgArr = is_array($config) ? $config : [];
        $syms = [];
        if (isset($cfgArr['symbols']) && is_array($cfgArr['symbols'])) {
            foreach ($cfgArr['symbols'] as $sv) {
                $st = trim((string)$sv);
                if ($st !== '') $syms[] = $st;
            }
        }
        if (empty($syms) && !empty($row['symbol'])) {
            $syms = [(string)$row['symbol']];
        }
        $assetMode = (strtolower((string)($cfgArr['asset_mode'] ?? '')) === 'multi' || count($syms) > 1) ? 'multi' : 'single';
        $out = [
            'id' => (int)$row['id'],
            'run_name' => (string)$row['run_name'],
            'symbol' => (string)$row['symbol'],
            'asset_mode' => $assetMode,
            'symbols' => $syms,
            'timeframe' => (string)$row['timeframe'],
            'date_from' => (string)$row['date_from'],
            'date_to' => (string)$row['date_to'],
            'status' => (string)$row['status'],
            'error_message' => $row['error_message'] ?? null,
            'created_at' => (string)$row['created_at'],
            'completed_at' => $row['completed_at'] ?? null,
            'summary' => (is_array($result) && isset($result['summary'])) ? $result['summary'] : null,
        ];
        if ($includeFullResult) {
            $out['config'] = $cfgArr;
            $out['result'] = is_array($result) ? $result : null;
        }
        return $out;
    }

    private function pruneBacktestJobs(): void
    {
        if (!$this->isSqlite()) {
            return;
        }
        $this->pdo->exec("
            DELETE FROM backtest_jobs
            WHERE id NOT IN (SELECT id FROM backtest_jobs ORDER BY id DESC LIMIT 30)
        ");
    }

    public function createBacktestJob(
        string $runName,
        string $symbol,
        string $timeframe,
        string $dateFrom,
        string $dateTo,
        array $config
    ): array {
        $nowIso = gmdate('c');
        $cfgJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO backtest_jobs (
                    run_name, symbol, timeframe, date_from, date_to, status, config_json, created_at
                ) VALUES (:rn, :sy, :tf, :df, :dt, 'QUEUED', :cfg, :ca)
            ");
            $stmt->execute([
                ':rn' => $runName,
                ':sy' => $symbol,
                ':tf' => $timeframe,
                ':df' => $dateFrom,
                ':dt' => $dateTo,
                ':cfg' => $cfgJson,
                ':ca' => $nowIso,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            $this->pruneBacktestJobs();
            return $this->getBacktestJob($id);
        }

        $data = $this->loadJson();
        $data['seq']['backtest_jobs'] = ($data['seq']['backtest_jobs'] ?? 0) + 1;
        $row = [
            'id' => $data['seq']['backtest_jobs'],
            'run_name' => $runName,
            'symbol' => $symbol,
            'timeframe' => $timeframe,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'status' => 'QUEUED',
            'config_json' => $cfgJson,
            'result_json' => null,
            'error_message' => null,
            'created_at' => $nowIso,
            'completed_at' => null,
        ];
        $data['backtest_jobs'][] = $row;
        $data['backtest_jobs'] = array_slice($data['backtest_jobs'], -30);
        $this->saveJson($data);
        return $this->formatBacktestJobRow($row, true);
    }

    public function claimPendingBacktestJobs(int $limit = 3): array
    {
        $limit = min(max(1, $limit), 5);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                SELECT * FROM backtest_jobs
                WHERE status = 'QUEUED'
                ORDER BY id ASC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
            if (empty($rows)) {
                return [];
            }
            $upd = $this->pdo->prepare("UPDATE backtest_jobs SET status = 'RUNNING' WHERE id = :id");
            $claimed = [];
            foreach ($rows as $r) {
                $upd->execute([':id' => (int)$r['id']]);
                $r['status'] = 'RUNNING';
                $claimed[] = $this->formatBacktestJobRow($r, true);
            }
            return $claimed;
        }
        $data = $this->loadJson();
        $claimed = [];
        foreach ($data['backtest_jobs'] as &$r) {
            if (($r['status'] ?? '') === 'QUEUED' && count($claimed) < $limit) {
                $r['status'] = 'RUNNING';
                $claimed[] = $this->formatBacktestJobRow($r, true);
            }
        }
        if (!empty($claimed)) {
            $this->saveJson($data);
        }
        return $claimed;
    }

    public function listBacktestJobs(int $limit = 30): array
    {
        $limit = min(max(1, $limit), 30);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM backtest_jobs ORDER BY id DESC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return array_map(fn($r) => $this->formatBacktestJobRow($r, false), $stmt->fetchAll());
        }
        $data = $this->loadJson();
        $rows = array_slice(array_reverse($data['backtest_jobs'] ?? []), 0, $limit);
        return array_map(fn($r) => $this->formatBacktestJobRow($r, false), $rows);
    }

    public function getBacktestJob(int $id): ?array
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM backtest_jobs WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            return $row ? $this->formatBacktestJobRow($row, true) : null;
        }
        $data = $this->loadJson();
        foreach ($data['backtest_jobs'] ?? [] as $r) {
            if ((int)$r['id'] === $id) {
                return $this->formatBacktestJobRow($r, true);
            }
        }
        return null;
    }

    public function completeBacktestJob(int $id, string $status, $result, ?string $errorMessage): bool
    {
        $nowIso = gmdate('c');
        $cleanStatus = in_array(strtoupper($status), ['COMPLETED', 'FAILED'], true) ? strtoupper($status) : 'FAILED';
        $resJson = ($result !== null) ? json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE backtest_jobs
                SET status = :st, result_json = :res, error_message = :err, completed_at = :comp
                WHERE id = :id
            ");
            $stmt->execute([
                ':st' => $cleanStatus,
                ':res' => $resJson,
                ':err' => $errorMessage,
                ':comp' => $nowIso,
                ':id' => $id,
            ]);
            $this->pruneBacktestJobs();
            return $stmt->rowCount() > 0;
        }

        $data = $this->loadJson();
        $found = false;
        foreach ($data['backtest_jobs'] as &$r) {
            if ((int)$r['id'] === $id) {
                $r['status'] = $cleanStatus;
                $r['result_json'] = $resJson;
                $r['error_message'] = $errorMessage;
                $r['completed_at'] = $nowIso;
                $found = true;
                break;
            }
        }
        $this->saveJson($data);
        return $found;
    }

    public function deleteBacktestJob(int $id): bool
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("DELETE FROM backtest_jobs WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        }
        $data = $this->loadJson();
        $before = count($data['backtest_jobs'] ?? []);
        $data['backtest_jobs'] = array_values(array_filter($data['backtest_jobs'] ?? [], fn($r) => (int)$r['id'] !== $id));
        $this->saveJson($data);
        return count($data['backtest_jobs']) < $before;
    }

    // ---------- Generic Settings Helpers ----------
    public function setSetting(string $key, string $value): void
    {
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO settings (key, value, updated_at) VALUES (:k, :v, :u)
                ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at
            ");
            $stmt->execute([':k' => $key, ':v' => $value, ':u' => $nowIso]);
            return;
        }
        $data = $this->loadJson();
        $data['settings'][$key] = $value;
        $this->saveJson($data);
    }

    public function getSetting(string $key, string $default = ''): string
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT value FROM settings WHERE key = :k LIMIT 1");
            $stmt->execute([':k' => $key]);
            $v = $stmt->fetchColumn();
            return $v !== false ? (string)$v : $default;
        }
        $data = $this->loadJson();
        return isset($data['settings'][$key]) ? (string)$data['settings'][$key] : $default;
    }

    // ---------- Live Algo Clients & Remote Command Queue ----------
    private function formatAlgoClientRow(array $row): array
    {
        $cfg = !empty($row['config_json']) ? json_decode((string)$row['config_json'], true) : [];
        $tel = !empty($row['telemetry_json']) ? json_decode((string)$row['telemetry_json'], true) : null;
        $cfgArr = is_array($cfg) ? $cfg : [];
        $telArr = is_array($tel) ? $tel : null;
        $syms = [];
        $rawSyms = (is_array($telArr) && isset($telArr['symbols']) && is_array($telArr['symbols']) && !empty($telArr['symbols']))
            ? $telArr['symbols']
            : (isset($cfgArr['symbols']) && is_array($cfgArr['symbols']) ? $cfgArr['symbols'] : []);
        foreach ($rawSyms as $sv) {
            $st = trim((string)$sv);
            if ($st !== '') $syms[] = $st;
        }
        if (empty($syms) && !empty($row['symbol'])) {
            $syms = [(string)$row['symbol']];
        }
        $rawMode = strtolower((string)(($telArr['asset_mode'] ?? null) ?: ($cfgArr['asset_mode'] ?? '')));
        $assetMode = ($rawMode === 'multi' || count($syms) > 1) ? 'multi' : 'single';
        return [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'symbol' => (string)$row['symbol'],
            'asset_mode' => $assetMode,
            'symbols' => array_values(array_unique($syms)),
            'timeframe' => (string)$row['timeframe'],
            'magic_number' => (int)$row['magic_number'],
            'status' => (string)$row['status'],
            'allocated_capital' => round((float)$row['allocated_capital'], 2),
            'config' => $cfgArr,
            'telemetry' => $telArr,
            'created_at' => (string)$row['created_at'],
            'updated_at' => (string)$row['updated_at'],
        ];
    }

    public function listAlgoClients(): array
    {
        if ($this->isSqlite()) {
            $rows = $this->pdo->query("SELECT * FROM algo_clients ORDER BY id DESC")->fetchAll();
            return array_map(fn($r) => $this->formatAlgoClientRow($r), $rows);
        }
        $data = $this->loadJson();
        return array_map(fn($r) => $this->formatAlgoClientRow($r), array_reverse($data['algo_clients'] ?? []));
    }

    public function getAlgoClient(int $id): ?array
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM algo_clients WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            return $row ? $this->formatAlgoClientRow($row) : null;
        }
        $data = $this->loadJson();
        foreach ($data['algo_clients'] ?? [] as $r) {
            if ((int)$r['id'] === $id) {
                return $this->formatAlgoClientRow($r);
            }
        }
        return null;
    }

    public function getActiveAlgoClientBySymbol(string $symbol, int $excludeId = 0): ?array
    {
        $symUp = strtoupper(trim($symbol));
        if ($symUp === '') {
            return null;
        }
        foreach ($this->listAlgoClients() as $c) {
            if (strtoupper((string)$c['status']) === 'STOPPED' || (int)$c['id'] === $excludeId) {
                continue;
            }
            $syms = is_array($c['symbols'] ?? null) && !empty($c['symbols']) ? $c['symbols'] : [$c['symbol']];
            foreach ($syms as $s) {
                if (strtoupper(trim((string)$s)) === $symUp) {
                    return $c;
                }
            }
        }
        return null;
    }

    public function getTotalActiveAllocatedCapital(int $excludeId = 0): float
    {
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(allocated_capital), 0) FROM algo_clients
                WHERE status != 'STOPPED' AND id != :ex
            ");
            $stmt->execute([':ex' => $excludeId]);
            return round((float)($stmt->fetchColumn() ?: 0), 2);
        }
        $sum = 0.0;
        foreach ($this->listAlgoClients() as $c) {
            if ($c['status'] !== 'STOPPED' && $c['id'] !== $excludeId) {
                $sum += (float)$c['allocated_capital'];
            }
        }
        return round($sum, 2);
    }

    public function createAlgoClient(string $name, string $symbol, string $timeframe, float $allocatedCapital, array $config): array
    {
        $nowIso = gmdate('c');
        $cfgJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            // Reserve unique temp magic number then set final 810000 + id atomically
            $tmpMagic = -1 * (int)(microtime(true) * 1000);
            $stmt = $this->pdo->prepare("
                INSERT INTO algo_clients (
                    name, symbol, timeframe, magic_number, status, allocated_capital, config_json, created_at, updated_at
                ) VALUES (:n, :s, :tf, :mg, 'RUNNING', :cap, :cfg, :ca, :ua)
            ");
            $stmt->execute([
                ':n' => $name,
                ':s' => $symbol,
                ':tf' => $timeframe,
                ':mg' => $tmpMagic,
                ':cap' => round($allocatedCapital, 2),
                ':cfg' => $cfgJson,
                ':ca' => $nowIso,
                ':ua' => $nowIso,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            $magic = 810000 + $id;
            $upd = $this->pdo->prepare("UPDATE algo_clients SET magic_number = :mg WHERE id = :id");
            $upd->execute([':mg' => $magic, ':id' => $id]);
            return $this->getAlgoClient($id);
        }

        $data = $this->loadJson();
        $data['seq']['algo_clients'] = ($data['seq']['algo_clients'] ?? 0) + 1;
        $id = $data['seq']['algo_clients'];
        $row = [
            'id' => $id,
            'name' => $name,
            'symbol' => $symbol,
            'timeframe' => $timeframe,
            'magic_number' => 810000 + $id,
            'status' => 'RUNNING',
            'allocated_capital' => round($allocatedCapital, 2),
            'config_json' => $cfgJson,
            'telemetry_json' => null,
            'created_at' => $nowIso,
            'updated_at' => $nowIso,
        ];
        $data['algo_clients'][] = $row;
        $this->saveJson($data);
        return $this->formatAlgoClientRow($row);
    }

    public function updateAlgoClientConfig(int $id, float $allocatedCapital, array $config): ?array
    {
        $nowIso = gmdate('c');
        $cfgJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE algo_clients
                SET allocated_capital = :cap, config_json = :cfg, updated_at = :ua
                WHERE id = :id
            ");
            $stmt->execute([':cap' => round($allocatedCapital, 2), ':cfg' => $cfgJson, ':ua' => $nowIso, ':id' => $id]);
            return $this->getAlgoClient($id);
        }
        $data = $this->loadJson();
        foreach ($data['algo_clients'] as &$r) {
            if ((int)$r['id'] === $id) {
                $r['allocated_capital'] = round($allocatedCapital, 2);
                $r['config_json'] = $cfgJson;
                $r['updated_at'] = $nowIso;
                $this->saveJson($data);
                return $this->formatAlgoClientRow($r);
            }
        }
        return null;
    }

    public function updateAlgoClientStatus(int $id, string $status): void
    {
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("UPDATE algo_clients SET status = :st, updated_at = :ua WHERE id = :id");
            $stmt->execute([':st' => $status, ':ua' => $nowIso, ':id' => $id]);
            return;
        }
        $data = $this->loadJson();
        foreach ($data['algo_clients'] as &$r) {
            if ((int)$r['id'] === $id) {
                $r['status'] = $status;
                $r['updated_at'] = $nowIso;
                break;
            }
        }
        $this->saveJson($data);
    }

    public function syncAlgoClientsTelemetry(array $snapshots): void
    {
        if (empty($snapshots)) {
            return;
        }
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            // Protect status from in-flight telemetry overwrite while PAUSE/STOP/RESUME command is still PENDING
            $pendingMap = [];
            $pRows = $this->pdo->query("
                SELECT DISTINCT client_id FROM algo_commands
                WHERE status = 'PENDING' AND action IN ('PAUSE', 'STOP', 'RESUME')
            ")->fetchAll();
            foreach ($pRows as $pr) {
                $pendingMap[(int)$pr['client_id']] = true;
            }

            $stmtFull = $this->pdo->prepare("
                UPDATE algo_clients
                SET status = :st, allocated_capital = :cap, telemetry_json = :tel, updated_at = :ua
                WHERE id = :id
            ");
            $stmtKeepStatus = $this->pdo->prepare("
                UPDATE algo_clients
                SET allocated_capital = :cap, telemetry_json = :tel, updated_at = :ua
                WHERE id = :id
            ");
            $stmtExists = $this->pdo->prepare("SELECT 1 FROM algo_clients WHERE id = :id LIMIT 1");
            $stmtDel = $this->pdo->prepare("SELECT 1 FROM algo_commands WHERE client_id = :id AND action = 'DELETE' AND status = 'PENDING' LIMIT 1");
            $stmtInsert = $this->pdo->prepare("
                INSERT OR IGNORE INTO algo_clients (
                    id, name, symbol, timeframe, magic_number, status, allocated_capital, config_json, telemetry_json, created_at, updated_at
                ) VALUES (:id, :n, :s, :tf, :mg, :st, :cap, :cfg, :tel, :ca, :ua)
            ");
            foreach ($snapshots as $snap) {
                if (!is_array($snap) || empty($snap['client_id'])) {
                    continue;
                }
                $cid = (int)$snap['client_id'];
                $st = strtoupper((string)($snap['status'] ?? 'RUNNING'));
                $cap = isset($snap['allocated_capital']) ? round((float)$snap['allocated_capital'], 2) : 0.0;
                $telJson = json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $stmtExists->execute([':id' => $cid]);
                $exists = (bool)$stmtExists->fetchColumn();
                if (!$exists) {
                    $stmtDel->execute([':id' => $cid]);
                    $pendingDel = (bool)$stmtDel->fetchColumn();
                    $hasOpen = !empty($snap['telemetry']['open_positions']) || !empty($snap['open_positions']);
                    if (!$pendingDel && ($st !== 'STOPPED' || $hasOpen)) {
                        $sym = strtoupper(trim((string)($snap['symbol'] ?? 'BTCUSDTm')));
                        $tf = strtoupper(trim((string)($snap['timeframe'] ?? 'M5')));
                        $name = trim((string)($snap['name'] ?? ($sym . ' ' . $tf . ' Algo')));
                        $magic = (int)($snap['magic_number'] ?? (810000 + $cid));
                        $cfgArr = is_array($snap['config'] ?? null) ? $snap['config'] : [
                            'symbol' => $sym,
                            'timeframe' => $tf,
                            'allocated_capital' => $cap,
                        ];
                        $cfgJson = json_encode($cfgArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        try {
                            $liveIds = array_values(array_filter(array_map(static fn($s) => (int)($s['client_id'] ?? 0), $snapshots)));
                            if ($liveIds) {
                                $ph = implode(',', $liveIds);
                                $this->pdo->prepare("UPDATE algo_clients SET status = 'STOPPED', updated_at = :ua WHERE UPPER(symbol) = UPPER(:s) AND status != 'STOPPED' AND id NOT IN ($ph)")
                                    ->execute([':ua' => $nowIso, ':s' => $sym]);
                            }
                            $stmtInsert->execute([
                                ':id' => $cid,
                                ':n' => $name,
                                ':s' => $sym,
                                ':tf' => $tf,
                                ':mg' => $magic,
                                ':st' => $st,
                                ':cap' => $cap,
                                ':cfg' => $cfgJson,
                                ':tel' => $telJson,
                                ':ca' => $nowIso,
                                ':ua' => $nowIso,
                            ]);
                        } catch (\Throwable $e) {
                            // Ignore unique constraint collision if another active client owns the symbol
                        }
                    }
                } elseif (!empty($pendingMap[$cid])) {
                    $stmtKeepStatus->execute([':cap' => $cap, ':tel' => $telJson, ':ua' => $nowIso, ':id' => $cid]);
                } else {
                    $stmtFull->execute([':st' => $st, ':cap' => $cap, ':tel' => $telJson, ':ua' => $nowIso, ':id' => $cid]);
                }
                $this->archiveAlgoTradesFromSnapshot($snap);
            }
            return;
        }
        $data = $this->loadJson();
        $byId = [];
        foreach ($snapshots as $s) {
            if (is_array($s) && !empty($s['client_id'])) {
                $byId[(int)$s['client_id']] = $s;
            }
        }
        $seen = [];
        foreach ($data['algo_clients'] as &$r) {
            $cid = (int)$r['id'];
            if (isset($byId[$cid])) {
                $seen[$cid] = true;
                $r['status'] = strtoupper((string)($byId[$cid]['status'] ?? $r['status']));
                $r['allocated_capital'] = isset($byId[$cid]['allocated_capital']) ? (float)$byId[$cid]['allocated_capital'] : $r['allocated_capital'];
                $r['telemetry_json'] = json_encode($byId[$cid]);
                $r['updated_at'] = $nowIso;
            }
        }
        unset($r);
        foreach ($byId as $cid => $snap) {
            if (!empty($seen[$cid])) continue;
            $st = strtoupper((string)($snap['status'] ?? 'RUNNING'));
            $hasOpen = !empty($snap['telemetry']['open_positions']) || !empty($snap['open_positions']);
            if ($st === 'STOPPED' && !$hasOpen) continue;
            $sym = strtoupper(trim((string)($snap['symbol'] ?? 'BTCUSDTm')));
            $tf = strtoupper(trim((string)($snap['timeframe'] ?? 'M5')));
            $cap = isset($snap['allocated_capital']) ? round((float)$snap['allocated_capital'], 2) : 0.0;
            $data['algo_clients'][] = [
                'id' => $cid,
                'name' => trim((string)($snap['name'] ?? ($sym . ' ' . $tf . ' Algo'))),
                'symbol' => $sym,
                'timeframe' => $tf,
                'magic_number' => (int)($snap['magic_number'] ?? (810000 + $cid)),
                'status' => $st,
                'allocated_capital' => $cap,
                'config_json' => json_encode(is_array($snap['config'] ?? null) ? $snap['config'] : ['symbol' => $sym, 'timeframe' => $tf, 'allocated_capital' => $cap]),
                'telemetry_json' => json_encode($snap),
                'created_at' => $nowIso,
                'updated_at' => $nowIso,
            ];
        }
        $this->saveJson($data);
    }

    public function archiveAlgoTradesFromSnapshot(array $snap, ?array $clientMeta = null): int
    {
        $trades = is_array($snap['trades'] ?? null)
            ? $snap['trades']
            : (is_array($snap['recent_trades'] ?? null) ? $snap['recent_trades'] : []);
        if (empty($trades)) {
            return 0;
        }
        $cid = (int)($snap['client_id'] ?? ($clientMeta['id'] ?? 0));
        $cname = (string)($snap['name'] ?? ($clientMeta['name'] ?? ''));
        $defSym = (string)($snap['symbol'] ?? ($clientMeta['symbol'] ?? ''));
        $tf = (string)($snap['timeframe'] ?? ($clientMeta['timeframe'] ?? ''));
        $nowIso = gmdate('c');
        $saved = 0;

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT OR IGNORE INTO algo_trade_archive (
                    deal_ticket, client_id, client_name, symbol, timeframe, direction, lot, pnl, closed_at, archived_at
                ) VALUES (:dt, :cid, :cn, :sy, :tf, :dir, :lot, :pnl, :ca, :aa)
            ");
            foreach ($trades as $tr) {
                if (!is_array($tr)) continue;
                $ticket = (int)($tr['deal_ticket'] ?? 0);
                if ($ticket <= 0 || !isset($tr['pnl']) || !is_numeric($tr['pnl'])) continue;
                $closedAt = (string)($tr['closed_at'] ?? $tr['time'] ?? '');
                if ($closedAt === '') continue;
                $stmt->execute([
                    ':dt' => $ticket,
                    ':cid' => $cid,
                    ':cn' => $cname,
                    ':sy' => (string)($tr['symbol'] ?? $defSym),
                    ':tf' => $tf,
                    ':dir' => strtoupper((string)($tr['direction'] ?? $tr['side'] ?? '')),
                    ':lot' => round((float)($tr['lot'] ?? 0), 4),
                    ':pnl' => round((float)$tr['pnl'], 2),
                    ':ca' => $closedAt,
                    ':aa' => $nowIso,
                ]);
                if ($stmt->rowCount() > 0) $saved++;
            }
            return $saved;
        }

        $data = $this->loadJson();
        $arch = is_array($data['algo_trade_archive'] ?? null) ? $data['algo_trade_archive'] : [];
        $seen = [];
        foreach ($arch as $a) {
            if (!empty($a['deal_ticket'])) $seen[(int)$a['deal_ticket']] = true;
        }
        foreach ($trades as $tr) {
            if (!is_array($tr)) continue;
            $ticket = (int)($tr['deal_ticket'] ?? 0);
            if ($ticket <= 0 || isset($seen[$ticket]) || !isset($tr['pnl']) || !is_numeric($tr['pnl'])) continue;
            $closedAt = (string)($tr['closed_at'] ?? $tr['time'] ?? '');
            if ($closedAt === '') continue;
            $arch[] = [
                'deal_ticket' => $ticket,
                'client_id' => $cid,
                'client_name' => $cname,
                'symbol' => (string)($tr['symbol'] ?? $defSym),
                'timeframe' => $tf,
                'direction' => strtoupper((string)($tr['direction'] ?? $tr['side'] ?? '')),
                'lot' => round((float)($tr['lot'] ?? 0), 4),
                'pnl' => round((float)$tr['pnl'], 2),
                'closed_at' => $closedAt,
                'archived_at' => $nowIso,
            ];
            $seen[$ticket] = true;
            $saved++;
        }
        if ($saved > 0) {
            $data['algo_trade_archive'] = $arch;
            $this->saveJson($data);
        }
        return $saved;
    }

    public function listArchivedAlgoTrades(): array
    {
        if ($this->isSqlite()) {
            $rows = $this->pdo->query("SELECT * FROM algo_trade_archive ORDER BY closed_at ASC")->fetchAll();
            return array_map(static function ($r) {
                return [
                    'deal_ticket' => (int)$r['deal_ticket'],
                    'client_id' => (int)$r['client_id'],
                    'client_name' => (string)$r['client_name'],
                    'symbol' => (string)$r['symbol'],
                    'timeframe' => (string)$r['timeframe'],
                    'direction' => (string)$r['direction'],
                    'lot' => (float)$r['lot'],
                    'pnl' => round((float)$r['pnl'], 2),
                    'closed_at' => (string)$r['closed_at'],
                    'archived_at' => (string)$r['archived_at'],
                ];
            }, $rows);
        }
        $data = $this->loadJson();
        return is_array($data['algo_trade_archive'] ?? null) ? $data['algo_trade_archive'] : [];
    }

    public function deleteAlgoClient(int $id): bool
    {
        $existing = $this->getAlgoClient($id);
        if ($existing && is_array($existing['telemetry'] ?? null)) {
            $this->archiveAlgoTradesFromSnapshot($existing['telemetry'], $existing);
        }
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("DELETE FROM algo_clients WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        }
        $data = $this->loadJson();
        $before = count($data['algo_clients'] ?? []);
        $data['algo_clients'] = array_values(array_filter($data['algo_clients'] ?? [], fn($r) => (int)$r['id'] !== $id));
        $this->saveJson($data);
        return count($data['algo_clients']) < $before;
    }

    public function enqueueAlgoCommand(int $clientId, string $action, array $payload = []): array
    {
        $nowIso = gmdate('c');
        $act = strtoupper(trim($action));
        $pJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO algo_commands (client_id, action, payload_json, status, created_at)
                VALUES (:cid, :act, :p, 'PENDING', :ca)
            ");
            $stmt->execute([':cid' => $clientId, ':act' => $act, ':p' => $pJson, ':ca' => $nowIso]);
            $id = (int)$this->pdo->lastInsertId();
            return ['id' => $id, 'client_id' => $clientId, 'action' => $act, 'payload' => $payload, 'status' => 'PENDING', 'created_at' => $nowIso];
        }
        $data = $this->loadJson();
        $data['seq']['algo_commands'] = ($data['seq']['algo_commands'] ?? 0) + 1;
        $cmd = [
            'id' => $data['seq']['algo_commands'],
            'client_id' => $clientId,
            'action' => $act,
            'payload_json' => $pJson,
            'status' => 'PENDING',
            'message' => null,
            'created_at' => $nowIso,
            'completed_at' => null,
        ];
        $data['algo_commands'][] = $cmd;
        $this->saveJson($data);
        return ['id' => $cmd['id'], 'client_id' => $clientId, 'action' => $act, 'payload' => $payload, 'status' => 'PENDING', 'created_at' => $nowIso];
    }

    public function getPendingAlgoCommands(int $limit = 10): array
    {
        $limit = min(max(1, $limit), 20);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM algo_commands WHERE status = 'PENDING' ORDER BY id ASC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_slice(array_values(array_filter($data['algo_commands'] ?? [], fn($c) => ($c['status'] ?? '') === 'PENDING')), 0, $limit);
        }
        return array_map(fn($r) => [
            'id' => (int)$r['id'],
            'client_id' => (int)$r['client_id'],
            'action' => (string)$r['action'],
            'payload' => !empty($r['payload_json']) ? json_decode((string)$r['payload_json'], true) : [],
            'status' => (string)$r['status'],
            'created_at' => (string)$r['created_at'],
        ], $rows);
    }

    public function ackAlgoCommand(int $cmdId, string $status, string $message): bool
    {
        $nowIso = gmdate('c');
        $st = in_array(strtoupper($status), ['DONE', 'FAILED'], true) ? strtoupper($status) : 'DONE';
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE algo_commands SET status = :st, message = :msg, completed_at = :ca WHERE id = :id
            ");
            $stmt->execute([':st' => $st, ':msg' => $message, ':ca' => $nowIso, ':id' => $cmdId]);
            // Keep latest 50 finished algo commands (zero bloat)
            $this->pdo->exec("
                DELETE FROM algo_commands
                WHERE status != 'PENDING' AND id NOT IN (SELECT id FROM algo_commands ORDER BY id DESC LIMIT 50)
            ");
            return $stmt->rowCount() > 0;
        }
        $data = $this->loadJson();
        $found = false;
        foreach ($data['algo_commands'] as &$c) {
            if ((int)$c['id'] === $cmdId) {
                $c['status'] = $st;
                $c['message'] = $message;
                $c['completed_at'] = $nowIso;
                $found = true;
                break;
            }
        }
        $this->saveJson($data);
        return $found;
    }

    // ---------- Manual Trade Desk Snapshot & Command Queue ----------
    public function listMt5Symbols(int $limit = 150): array
    {
        return $this->searchMt5Symbols('', $limit);
    }

    public function saveManualDeskSnapshot(array $snapshot): void
    {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            $this->setSetting('manual_desk_live_json', $json);
        }
    }

    public function getManualDeskSnapshot(): ?array
    {
        $raw = $this->getSetting('manual_desk_live_json', '');
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function formatManualCommandRow(array $r): array
    {
        return [
            'id' => (int)$r['id'],
            'action' => (string)$r['action'],
            'payload' => !empty($r['payload_json']) ? (json_decode((string)$r['payload_json'], true) ?: []) : [],
            'status' => (string)$r['status'],
            'message' => isset($r['message']) && $r['message'] !== null ? (string)$r['message'] : null,
            'result' => !empty($r['result_json']) ? json_decode((string)$r['result_json'], true) : null,
            'created_at' => (string)$r['created_at'],
            'completed_at' => isset($r['completed_at']) && $r['completed_at'] !== null ? (string)$r['completed_at'] : null,
        ];
    }

    public function enqueueManualCommand(string $action, array $payload = []): array
    {
        $nowIso = gmdate('c');
        $act = strtoupper(trim($action));
        $pJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO manual_commands (action, payload_json, status, created_at)
                VALUES (:act, :p, 'PENDING', :ca)
            ");
            $stmt->execute([':act' => $act, ':p' => $pJson, ':ca' => $nowIso]);
            $id = (int)$this->pdo->lastInsertId();
            return [
                'id' => $id,
                'action' => $act,
                'payload' => $payload,
                'status' => 'PENDING',
                'message' => null,
                'result' => null,
                'created_at' => $nowIso,
                'completed_at' => null,
            ];
        }

        $data = $this->loadJson();
        $data['seq']['manual_commands'] = ($data['seq']['manual_commands'] ?? 0) + 1;
        $cmd = [
            'id' => $data['seq']['manual_commands'],
            'action' => $act,
            'payload_json' => $pJson,
            'status' => 'PENDING',
            'message' => null,
            'result_json' => null,
            'created_at' => $nowIso,
            'completed_at' => null,
        ];
        $data['manual_commands'][] = $cmd;
        $this->saveJson($data);
        return $this->formatManualCommandRow($cmd);
    }

    public function getPendingManualCommands(int $limit = 15): array
    {
        $limit = min(max(1, $limit), 30);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM manual_commands WHERE status = 'PENDING' ORDER BY id ASC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_slice(
                array_values(array_filter($data['manual_commands'] ?? [], fn($c) => ($c['status'] ?? '') === 'PENDING')),
                0,
                $limit
            );
        }
        return array_map(fn($r) => [
            'id' => (int)$r['id'],
            'action' => (string)$r['action'],
            'payload' => !empty($r['payload_json']) ? (json_decode((string)$r['payload_json'], true) ?: []) : [],
            'status' => (string)$r['status'],
            'created_at' => (string)$r['created_at'],
        ], $rows);
    }

    public function ackManualCommand(int $cmdId, string $status, string $message, ?array $result = null): bool
    {
        $nowIso = gmdate('c');
        $st = in_array(strtoupper($status), ['DONE', 'FAILED'], true) ? strtoupper($status) : 'DONE';
        $resJson = ($result !== null) ? json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE manual_commands
                SET status = :st, message = :msg, result_json = :res, completed_at = :ca
                WHERE id = :id
            ");
            $stmt->execute([
                ':st' => $st,
                ':msg' => $message,
                ':res' => $resJson,
                ':ca' => $nowIso,
                ':id' => $cmdId,
            ]);
            // Keep latest 50 finished manual commands (zero bloat)
            $this->pdo->exec("
                DELETE FROM manual_commands
                WHERE status != 'PENDING' AND id NOT IN (SELECT id FROM manual_commands ORDER BY id DESC LIMIT 50)
            ");
            return $stmt->rowCount() > 0;
        }

        $data = $this->loadJson();
        $found = false;
        foreach ($data['manual_commands'] as &$c) {
            if ((int)$c['id'] === $cmdId) {
                $c['status'] = $st;
                $c['message'] = $message;
                $c['result_json'] = $resJson;
                $c['completed_at'] = $nowIso;
                $found = true;
                break;
            }
        }
        $pending = array_values(array_filter($data['manual_commands'] ?? [], fn($c) => ($c['status'] ?? '') === 'PENDING'));
        $finished = array_slice(array_values(array_filter($data['manual_commands'] ?? [], fn($c) => ($c['status'] ?? '') !== 'PENDING')), -50);
        $data['manual_commands'] = array_merge($finished, $pending);
        $this->saveJson($data);
        return $found;
    }

    public function getManualCommand(int $cmdId): ?array
    {
        if ($cmdId <= 0) {
            return null;
        }
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM manual_commands WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $cmdId]);
            $row = $stmt->fetch();
            return $row ? $this->formatManualCommandRow($row) : null;
        }
        $data = $this->loadJson();
        foreach ($data['manual_commands'] ?? [] as $c) {
            if ((int)$c['id'] === $cmdId) {
                return $this->formatManualCommandRow($c);
            }
        }
        return null;
    }

    public function listRecentManualCommands(int $limit = 15): array
    {
        $limit = min(max(1, $limit), 50);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM manual_commands ORDER BY id DESC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $all = array_reverse($data['manual_commands'] ?? []);
            $rows = array_slice($all, 0, $limit);
        }
        return array_map(fn($r) => $this->formatManualCommandRow($r), $rows);
    }

    // ---------- Capital Ledger (Deposits, Payouts, Reinvest & Profit Split) ----------
    private function formatCapitalLedgerRow(array $r): array
    {
        $et = strtoupper((string)($r['entry_type'] ?? 'PAYOUT'));
        $amt = round((float)($r['amount_usd'] ?? 0.0), 2);
        $payAmt = isset($r['payout_amount']) ? round((float)$r['payout_amount'], 2) : ($et === 'PAYOUT' ? $amt : 0.0);
        $reinvAmt = isset($r['reinvest_amount']) ? round((float)$r['reinvest_amount'], 2) : ($et === 'REINVEST' ? $amt : 0.0);
        return [
            'id' => (int)($r['id'] ?? 0),
            'entry_type' => $et,
            'amount_usd' => $amt,
            'payout_amount' => $payAmt,
            'reinvest_amount' => $reinvAmt,
            'target_department' => strtolower((string)($r['target_department'] ?? '')),
            'status' => strtoupper((string)($r['status'] ?? 'CONFIRMED')),
            'expected_mt5_balance' => round((float)($r['expected_mt5_balance'] ?? 0.0), 2),
            'confirmed_at' => (string)($r['confirmed_at'] ?? ''),
            'method' => (string)($r['method'] ?? ''),
            'note' => (string)($r['note'] ?? ''),
            'recorded_at' => (string)($r['recorded_at'] ?? ''),
            'created_at' => (string)($r['created_at'] ?? ''),
        ];
    }

    public function listCapitalLedger(int $limit = 50): array
    {
        $limit = min(max(1, $limit), 200);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                SELECT * FROM capital_ledger
                ORDER BY recorded_at DESC, id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
            return array_map(fn($r) => $this->formatCapitalLedgerRow($r), $rows);
        }

        $data = $this->loadJson();
        $rows = is_array($data['capital_ledger'] ?? null) ? $data['capital_ledger'] : [];
        usort($rows, static function ($a, $b) {
            $cmp = strcmp((string)($b['recorded_at'] ?? ''), (string)($a['recorded_at'] ?? ''));
            return $cmp !== 0 ? $cmp : ((int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0));
        });
        return array_map(fn($r) => $this->formatCapitalLedgerRow($r), array_slice($rows, 0, $limit));
    }

    public function getCapitalLedgerTotals(): array
    {
        $deposited = 0.0;
        $payouts = 0.0;
        $pendingPayouts = 0.0;
        $bucketToReserve = 0.0;
        $count = 0;

        $rows = $this->listCapitalLedger(200);
        foreach ($rows as $r) {
            $et = strtoupper((string)($r['entry_type'] ?? ''));
            $st = strtoupper((string)($r['status'] ?? 'CONFIRMED'));
            $amt = (float)($r['amount_usd'] ?? 0.0);
            $count++;
            if ($et === 'DEPOSIT') {
                $deposited += $amt;
            } elseif ($et === 'PAYOUT') {
                if ($st === 'PENDING') {
                    $pendingPayouts += $amt;
                } else {
                    $payouts += $amt;
                }
            } elseif ($et === 'BUCKET_TO_RESERVE') {
                $bucketToReserve += $amt;
            }
        }

        return [
            'total_deposited' => round($deposited, 2),
            'total_payouts' => round($payouts, 2),
            'pending_payouts' => round($pendingPayouts, 2),
            'bucket_to_reserve' => round($bucketToReserve, 2),
            'net_principal' => round($deposited - $payouts, 2),
            'entry_count' => $count,
        ];
    }

    public function confirmCapitalLedgerEntry(int $id): bool
    {
        $nowIso = gmdate('c');
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("UPDATE capital_ledger SET status = 'CONFIRMED', confirmed_at = :ca WHERE id = :id");
            $stmt->execute([':ca' => $nowIso, ':id' => $id]);
            return $stmt->rowCount() > 0;
        }
        $data = $this->loadJson();
        $rows = is_array($data['capital_ledger'] ?? null) ? $data['capital_ledger'] : [];
        $found = false;
        foreach ($rows as &$r) {
            if ((int)($r['id'] ?? 0) === $id) {
                $r['status'] = 'CONFIRMED';
                $r['confirmed_at'] = $nowIso;
                $found = true;
                break;
            }
        }
        unset($r);
        if ($found) {
            $data['capital_ledger'] = $rows;
            $this->saveJson($data);
        }
        return $found;
    }

    public function confirmPendingPayoutsIfMatched(float $currentMt5Balance): int
    {
        if ($currentMt5Balance <= 0) {
            return 0;
        }
        $nowIso = gmdate('c');
        $confirmed = 0;
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE capital_ledger
                SET status = 'CONFIRMED', confirmed_at = :ca
                WHERE entry_type = 'PAYOUT'
                  AND status = 'PENDING'
                  AND expected_mt5_balance > 0
                  AND :bal <= (expected_mt5_balance + 0.01)
            ");
            $stmt->execute([':ca' => $nowIso, ':bal' => $currentMt5Balance]);
            return $stmt->rowCount();
        }
        $data = $this->loadJson();
        $rows = is_array($data['capital_ledger'] ?? null) ? $data['capital_ledger'] : [];
        foreach ($rows as &$r) {
            if (strtoupper((string)($r['entry_type'] ?? '')) === 'PAYOUT'
                && strtoupper((string)($r['status'] ?? 'CONFIRMED')) === 'PENDING'
                && (float)($r['expected_mt5_balance'] ?? 0) > 0
                && $currentMt5Balance <= ((float)$r['expected_mt5_balance'] + 0.01)
            ) {
                $r['status'] = 'CONFIRMED';
                $r['confirmed_at'] = $nowIso;
                $confirmed++;
            }
        }
        unset($r);
        if ($confirmed > 0) {
            $data['capital_ledger'] = $rows;
            $this->saveJson($data);
        }
        return $confirmed;
    }

    public function addCapitalLedgerEntry(
        string $entryType,
        float $amountUsd,
        string $method = '',
        string $note = '',
        ?string $recordedAt = null,
        float $payoutAmount = 0.0,
        float $reinvestAmount = 0.0,
        string $targetDepartment = '',
        string $status = 'CONFIRMED',
        float $expectedMt5Balance = 0.0
    ): array {
        $etRaw = strtoupper(trim($entryType));
        $et = in_array($etRaw, ['PAYOUT', 'DEPOSIT', 'REINVEST', 'PROFIT_SPLIT', 'BUCKET_TO_RESERVE'], true) ? $etRaw : 'PAYOUT';
        $stRaw = strtoupper(trim($status));
        $st = in_array($stRaw, ['PENDING', 'CONFIRMED'], true) ? $stRaw : 'CONFIRMED';
        $expBal = round(max(0.0, $expectedMt5Balance), 2);
        $nowIso = gmdate('c');
        $confAt = ($st === 'CONFIRMED') ? $nowIso : '';
        $amt = round($amountUsd, 2);
        $payAmt = round(max(0.0, $payoutAmount), 2);
        $reinvAmt = round(max(0.0, $reinvestAmount), 2);
        if ($et === 'PAYOUT' && $payAmt <= 0) {
            $payAmt = $amt;
        }
        if ($et === 'REINVEST' && $reinvAmt <= 0) {
            $reinvAmt = $amt;
        }
        $targetClean = strtolower(trim($targetDepartment));
        $nowIso = gmdate('c');
        $recIso = ($recordedAt !== null && trim($recordedAt) !== '') ? trim($recordedAt) : $nowIso;
        $methodClean = substr(trim($method), 0, 80);
        $noteClean = substr(trim($note), 0, 240);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO capital_ledger (entry_type, amount_usd, payout_amount, reinvest_amount, target_department, status, expected_mt5_balance, confirmed_at, method, note, recorded_at, created_at)
                VALUES (:et, :amt, :pay, :reinv, :td, :st, :expb, :ca_conf, :m, :n, :rec, :ca)
            ");
            $stmt->execute([
                ':et' => $et,
                ':amt' => $amt,
                ':pay' => $payAmt,
                ':reinv' => $reinvAmt,
                ':td' => $targetClean,
                ':st' => $st,
                ':expb' => $expBal,
                ':ca_conf' => $confAt,
                ':m' => $methodClean,
                ':n' => $noteClean,
                ':rec' => $recIso,
                ':ca' => $nowIso,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            return $this->formatCapitalLedgerRow([
                'id' => $id,
                'entry_type' => $et,
                'amount_usd' => $amt,
                'payout_amount' => $payAmt,
                'reinvest_amount' => $reinvAmt,
                'target_department' => $targetClean,
                'status' => $st,
                'expected_mt5_balance' => $expBal,
                'confirmed_at' => $confAt,
                'method' => $methodClean,
                'note' => $noteClean,
                'recorded_at' => $recIso,
                'created_at' => $nowIso,
            ]);
        }

        $data = $this->loadJson();
        if (!isset($data['capital_ledger']) || !is_array($data['capital_ledger'])) {
            $data['capital_ledger'] = [];
        }
        $nextId = (int)($data['seq']['capital_ledger'] ?? 0) + 1;
        $data['seq']['capital_ledger'] = $nextId;
        $row = [
            'id' => $nextId,
            'entry_type' => $et,
            'amount_usd' => $amt,
            'payout_amount' => $payAmt,
            'reinvest_amount' => $reinvAmt,
            'target_department' => $targetClean,
            'status' => $st,
            'expected_mt5_balance' => $expBal,
            'confirmed_at' => $confAt,
            'method' => $methodClean,
            'note' => $noteClean,
            'recorded_at' => $recIso,
            'created_at' => $nowIso,
        ];
        $data['capital_ledger'][] = $row;
        $this->saveJson($data);
        return $this->formatCapitalLedgerRow($row);
    }

    public function deleteCapitalLedgerEntry(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("DELETE FROM capital_ledger WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        }

        $data = $this->loadJson();
        $rows = is_array($data['capital_ledger'] ?? null) ? $data['capital_ledger'] : [];
        $before = count($rows);
        $data['capital_ledger'] = array_values(array_filter($rows, static fn($r) => (int)($r['id'] ?? 0) !== $id));
        if (count($data['capital_ledger']) === $before) {
            return false;
        }
        $this->saveJson($data);
        return true;
    }

    // ---------- 2-Level Department Budgets (Algo, Manual, Investment, Hedge, Margin) ----------
    public function getDepartmentBudgets(): array
    {
        $raw = $this->getSetting('department_budgets_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (is_array($decoded) && array_key_exists('algo', $decoded) && array_key_exists('manual', $decoded)) {
            return [
                'algo' => round(max(0.0, (float)($decoded['algo'] ?? 0.0)), 2),
                'manual' => round(max(0.0, (float)($decoded['manual'] ?? 0.0)), 2),
                'investment' => round(max(0.0, (float)($decoded['investment'] ?? 0.0)), 2),
                'hedge' => round(max(0.0, (float)($decoded['hedge'] ?? 0.0)), 2),
                'margin' => round(max(0.0, (float)($decoded['margin'] ?? 0.0)), 2),
            ];
        }

        // First-time initialization from current active Algo valuation + Manual Desk allocated_capital
        $algoSum = 0.0;
        foreach ($this->listAlgoClients() as $c) {
            if (strtoupper((string)($c['status'] ?? 'STOPPED')) === 'STOPPED') {
                continue;
            }
            $tel = is_array($c['telemetry'] ?? null) ? $c['telemetry'] : [];
            if (isset($tel['cycle_balance']) && is_numeric($tel['cycle_balance'])) {
                $algoSum += max(0.0, (float)$tel['cycle_balance']);
            } elseif (isset($tel['current_balance']) && is_numeric($tel['current_balance'])) {
                $algoSum += max(0.0, (float)$tel['current_balance']);
            } else {
                $algoSum += max(0.0, (float)($c['allocated_capital'] ?? 0.0));
            }
        }
        $manualSnap = $this->getManualDeskSnapshot();
        $mSum = is_array($manualSnap['desk_summary'] ?? null) ? $manualSnap['desk_summary'] : [];
        $manualInit = isset($mSum['allocated_capital']) && is_numeric($mSum['allocated_capital'])
            ? max(0.0, (float)$mSum['allocated_capital']) : 0.0;

        $defaults = [
            'algo' => round($algoSum, 2),
            'manual' => round($manualInit, 2),
            'investment' => 0.0,
            'hedge' => 0.0,
            'margin' => 0.0,
        ];
        $this->saveDepartmentBudgets($defaults);
        return $defaults;
    }

    public function saveDepartmentBudgets(array $budgets): void
    {
        $clean = [
            'algo' => round(max(0.0, (float)($budgets['algo'] ?? 0.0)), 2),
            'manual' => round(max(0.0, (float)($budgets['manual'] ?? 0.0)), 2),
            'investment' => round(max(0.0, (float)($budgets['investment'] ?? 0.0)), 2),
            'hedge' => round(max(0.0, (float)($budgets['hedge'] ?? 0.0)), 2),
            'margin' => round(max(0.0, (float)($budgets['margin'] ?? 0.0)), 2),
        ];
        $this->setSetting('department_budgets_json', json_encode($clean, JSON_UNESCAPED_SLASHES));
    }

    // ---------- Prop-Firm Hypothesis Mode (Drawdown-Backed Virtual Size) ----------
    public function getPropHypothesisSettings(): array
    {
        $raw = $this->getSetting('prop_hypothesis_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [
                'enabled' => true,
                'dd_pct' => 10.0,
                'min_withdraw_usd' => 0.0,
            ];
        }
        $dd = isset($decoded['dd_pct']) && is_numeric($decoded['dd_pct']) ? (float)$decoded['dd_pct'] : 10.0;
        if ($dd < 1.0 || $dd > 100.0) {
            $dd = 10.0;
        }
        $minWd = isset($decoded['min_withdraw_usd']) && is_numeric($decoded['min_withdraw_usd'])
            ? round(max(0.0, (float)$decoded['min_withdraw_usd']), 2)
            : 0.0;
        return [
            'enabled' => array_key_exists('enabled', $decoded) ? (bool)$decoded['enabled'] : true,
            'dd_pct' => round($dd, 2),
            'min_withdraw_usd' => $minWd,
        ];
    }

    public function savePropHypothesisSettings(bool $enabled, float $ddPct, float $minWithdrawUsd = 0.0): array
    {
        $dd = round(max(1.0, min(100.0, $ddPct)), 2);
        $minWd = round(max(0.0, $minWithdrawUsd), 2);
        $clean = [
            'enabled' => $enabled,
            'dd_pct' => $dd,
            'min_withdraw_usd' => $minWd,
        ];
        $this->setSetting('prop_hypothesis_json', json_encode($clean, JSON_UNESCAPED_SLASHES));
        return $clean;
    }

    // ---------- Drawdown Control (Universal + 80%/90% Daily DD) ----------
    public function getDrawdownControlConfig(): array
    {
        $raw = $this->getSetting('drawdown_control_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [
                'universal_enabled' => true,
                'daily_enabled' => true,
                'daily_limit_pct' => 5.0,
                'daily_limit_usd' => 100.0,
                'daily_hedge_90_enabled' => true,
            ];
        }
        return [
            'universal_enabled' => array_key_exists('universal_enabled', $decoded) ? !empty($decoded['universal_enabled']) : true,
            'daily_enabled' => array_key_exists('daily_enabled', $decoded) ? !empty($decoded['daily_enabled']) : true,
            'daily_limit_pct' => isset($decoded['daily_limit_pct']) && is_numeric($decoded['daily_limit_pct'])
                ? round(max(0.0, min(100.0, (float)$decoded['daily_limit_pct'])), 2)
                : 5.0,
            'daily_limit_usd' => round(max(0.0, (float)($decoded['daily_limit_usd'] ?? 100.0)), 2),
            'daily_hedge_90_enabled' => array_key_exists('daily_hedge_90_enabled', $decoded) ? !empty($decoded['daily_hedge_90_enabled']) : true,
        ];
    }

    public function saveDrawdownControlConfig(array $cfg): array
    {
        $clean = [
            'universal_enabled' => array_key_exists('universal_enabled', $cfg) ? !empty($cfg['universal_enabled']) : true,
            'daily_enabled' => array_key_exists('daily_enabled', $cfg) ? !empty($cfg['daily_enabled']) : true,
            'daily_limit_pct' => isset($cfg['daily_limit_pct']) && is_numeric($cfg['daily_limit_pct'])
                ? round(max(0.0, min(100.0, (float)$cfg['daily_limit_pct'])), 2)
                : 5.0,
            'daily_limit_usd' => round(max(0.0, (float)($cfg['daily_limit_usd'] ?? 100.0)), 2),
            'daily_hedge_90_enabled' => array_key_exists('daily_hedge_90_enabled', $cfg) ? !empty($cfg['daily_hedge_90_enabled']) : true,
        ];
        $this->setSetting('drawdown_control_json', json_encode($clean, JSON_UNESCAPED_SLASHES));
        return $clean;
    }

    // ---------- Account Baseline & Fresh Start Reset (v10.1.3) ----------
    public function getAccountBaseline(): array
    {
        $raw = $this->getSetting('account_baseline_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [
                'baseline_balance_usd' => null,
                'baseline_set_at' => null,
                'reset_cutoff_at' => null,
            ];
        }
        return [
            'baseline_balance_usd' => isset($decoded['baseline_balance_usd']) && is_numeric($decoded['baseline_balance_usd'])
                ? round(max(0.0, (float)$decoded['baseline_balance_usd']), 2)
                : null,
            'baseline_set_at' => !empty($decoded['baseline_set_at']) ? (string)$decoded['baseline_set_at'] : null,
            'reset_cutoff_at' => !empty($decoded['reset_cutoff_at']) ? (string)$decoded['reset_cutoff_at'] : null,
        ];
    }

    public function saveAccountBaseline(float $balanceUsd, bool $freshReset = false, ?array $resetBudgets = null): array
    {
        $cur = $this->getAccountBaseline();
        $nowIso = gmdate('c');
        $next = [
            'baseline_balance_usd' => round(max(0.0, $balanceUsd), 2),
            'baseline_set_at' => $nowIso,
            'reset_cutoff_at' => $freshReset ? $nowIso : ($cur['reset_cutoff_at'] ?? null),
        ];
        $this->setSetting('account_baseline_json', json_encode($next, JSON_UNESCAPED_SLASHES));

        if ($freshReset) {
            if ($this->isSqlite()) {
                $this->pdo->exec("DELETE FROM algo_trade_archive");
                $this->pdo->exec("DELETE FROM capital_ledger");
                $this->pdo->exec("DELETE FROM monthly_pnl_statements");
            } else {
                $data = $this->loadJson();
                $data['algo_trade_archive'] = [];
                $data['capital_ledger'] = [];
                $data['monthly_pnl_statements'] = [];
                $this->saveJson($data);
            }
            $this->setSetting('manual_desk_snapshot_json', '');
            $this->setSetting('investment_snapshot_json', '');
            $this->setSetting('hedge_live_json', '');
            $this->saveDepartmentBudgets($resetBudgets ?? [
                'algo' => 0.0,
                'manual' => 0.0,
                'investment' => 0.0,
                'hedge' => 0.0,
                'margin' => 0.0,
            ]);
        }
        return $next;
    }

    // ---------- App Setup: Fixed Risk Capital Ceiling (v10.3.18) ----------
    public function getAppCapitalSetup(): array
    {
        $raw = $this->getSetting('app_capital_setup_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [
                'fixed_app_capital_usd' => null,
                'updated_at' => null,
            ];
        }
        $cap = isset($decoded['fixed_app_capital_usd']) && is_numeric($decoded['fixed_app_capital_usd'])
            ? round(max(0.0, (float)$decoded['fixed_app_capital_usd']), 2)
            : null;
        if ($cap !== null && $cap <= 0.0) {
            $cap = null;
        }
        return [
            'fixed_app_capital_usd' => $cap,
            'updated_at' => !empty($decoded['updated_at']) ? (string)$decoded['updated_at'] : null,
        ];
    }

    public function saveAppCapitalSetup(?float $fixedAppCapitalUsd): array
    {
        $cap = ($fixedAppCapitalUsd !== null && $fixedAppCapitalUsd > 0.0)
            ? round($fixedAppCapitalUsd, 2)
            : null;
        $next = [
            'fixed_app_capital_usd' => $cap,
            'updated_at' => gmdate('c'),
        ];
        $this->setSetting('app_capital_setup_json', json_encode($next, JSON_UNESCAPED_SLASHES));
        return $next;
    }

    public function getDefaultBudgetRatio(): array
    {
        $defaults = [
            'algo' => 30.0,
            'manual' => 20.0,
            'investment' => 30.0,
            'hedge' => 10.0,
            'margin' => 5.0,
        ];
        $raw = $this->getSetting('default_budget_ratio_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return $defaults;
        }
        $out = [];
        foreach ($defaults as $k => $def) {
            $out[$k] = isset($decoded[$k]) && is_numeric($decoded[$k])
                ? round(max(0.0, min(100.0, (float)$decoded[$k])), 2)
                : $def;
        }
        return $out;
    }

    public function saveDefaultBudgetRatio(array $ratio): array
    {
        $clean = [
            'algo' => round(max(0.0, (float)($ratio['algo'] ?? 0.0)), 2),
            'manual' => round(max(0.0, (float)($ratio['manual'] ?? 0.0)), 2),
            'investment' => round(max(0.0, (float)($ratio['investment'] ?? 0.0)), 2),
            'hedge' => round(max(0.0, (float)($ratio['hedge'] ?? 0.0)), 2),
            'margin' => round(max(0.0, (float)($ratio['margin'] ?? 0.0)), 2),
        ];
        $this->setSetting('default_budget_ratio_json', json_encode($clean, JSON_UNESCAPED_SLASHES));
        return $clean;
    }

    /**
     * Shared App Capital & Unbudgeted Free Pool summary for Manual/Algo/Capital controllers.
     */
    public function computeAppFreePoolSummary(float $mt5Balance): array
    {
        $appCfg = $this->getAppCapitalSetup();
        $fixed = $appCfg['fixed_app_capital_usd'];
        $isFixed = ($fixed !== null && $fixed > 0.0);
        $baseCap = $isFixed ? round($fixed, 2) : round($mt5Balance, 2);
        $ledgerTotals = $this->getCapitalLedgerTotals();
        $bucketToReserve = round((float)($ledgerTotals['bucket_to_reserve'] ?? 0.0), 2);
        $effectiveCap = $isFixed
            ? round($baseCap + $bucketToReserve, 2)
            : round($mt5Balance, 2);
        $budgets = $this->getDepartmentBudgets();
        $totalBudgeted = round(
            (float)($budgets['algo'] ?? 0.0)
            + (float)($budgets['manual'] ?? 0.0)
            + (float)($budgets['investment'] ?? 0.0)
            + (float)($budgets['hedge'] ?? 0.0)
            + (float)($budgets['margin'] ?? 0.0),
            2
        );
        return [
            'is_fixed_active' => $isFixed,
            'app_capital_usd' => $effectiveCap,
            'total_budgeted_usd' => $totalBudgeted,
            'unbudgeted_free_pool' => round(max(0.0, $effectiveCap - $totalBudgeted), 2),
        ];
    }

    // ---------- Portfolio Investment Module (Snapshots & Command Queue) ----------
    public function saveInvestmentSnapshot(array $snapshot): void
    {
        $this->setSetting('investment_snapshot_json', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function getInvestmentSnapshot(): array
    {
        $raw = $this->getSetting('investment_snapshot_json', '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    private function formatInvestmentCommandRow(array $r): array
    {
        return [
            'id' => (int)($r['id'] ?? 0),
            'action' => (string)($r['action'] ?? ''),
            'payload' => !empty($r['payload_json']) ? (json_decode((string)$r['payload_json'], true) ?: []) : [],
            'status' => (string)($r['status'] ?? 'PENDING'),
            'message' => (string)($r['message'] ?? ''),
            'result' => !empty($r['result_json']) ? json_decode((string)$r['result_json'], true) : null,
            'created_at' => (string)($r['created_at'] ?? ''),
            'completed_at' => $r['completed_at'] ?? null,
        ];
    }

    public function enqueueInvestmentCommand(string $action, array $payload = []): array
    {
        $nowIso = gmdate('c');
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO investment_commands (action, payload_json, status, created_at)
                VALUES (:act, :pj, 'PENDING', :ca)
            ");
            $stmt->execute([
                ':act' => $action,
                ':pj' => $payloadJson,
                ':ca' => $nowIso,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            return $this->formatInvestmentCommandRow([
                'id' => $id,
                'action' => $action,
                'payload_json' => $payloadJson,
                'status' => 'PENDING',
                'created_at' => $nowIso,
            ]);
        }

        $data = $this->loadJson();
        if (!isset($data['investment_commands']) || !is_array($data['investment_commands'])) {
            $data['investment_commands'] = [];
        }
        $nextId = (int)($data['seq']['investment_commands'] ?? 0) + 1;
        $data['seq']['investment_commands'] = $nextId;
        $row = [
            'id' => $nextId,
            'action' => $action,
            'payload_json' => $payloadJson,
            'status' => 'PENDING',
            'message' => null,
            'result_json' => null,
            'created_at' => $nowIso,
            'completed_at' => null,
        ];
        $data['investment_commands'][] = $row;
        $this->saveJson($data);
        return $this->formatInvestmentCommandRow($row);
    }

    public function getPendingInvestmentCommands(int $limit = 15): array
    {
        $limit = min(max(1, $limit), 50);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                SELECT * FROM investment_commands
                WHERE status = 'PENDING'
                ORDER BY id ASC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_slice(
                array_values(array_filter($data['investment_commands'] ?? [], fn($c) => ($c['status'] ?? '') === 'PENDING')),
                0,
                $limit
            );
        }
        return array_map(fn($r) => [
            'id' => (int)$r['id'],
            'action' => (string)$r['action'],
            'payload' => !empty($r['payload_json']) ? (json_decode((string)$r['payload_json'], true) ?: []) : [],
            'status' => (string)$r['status'],
            'created_at' => (string)$r['created_at'],
        ], $rows);
    }

    public function ackInvestmentCommand(int $cmdId, string $status, string $message, ?array $result = null): bool
    {
        $nowIso = gmdate('c');
        $st = in_array(strtoupper($status), ['DONE', 'FAILED'], true) ? strtoupper($status) : 'DONE';
        $resJson = ($result !== null) ? json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE investment_commands
                SET status = :st, message = :msg, result_json = :res, completed_at = :ca
                WHERE id = :id
            ");
            $stmt->execute([
                ':st' => $st,
                ':msg' => $message,
                ':res' => $resJson,
                ':ca' => $nowIso,
                ':id' => $cmdId,
            ]);
            $this->pdo->exec("
                DELETE FROM investment_commands
                WHERE status != 'PENDING' AND id NOT IN (SELECT id FROM investment_commands ORDER BY id DESC LIMIT 50)
            ");
            return $stmt->rowCount() > 0;
        }

        $data = $this->loadJson();
        $found = false;
        foreach ($data['investment_commands'] as &$c) {
            if ((int)$c['id'] === $cmdId) {
                $c['status'] = $st;
                $c['message'] = $message;
                $c['result_json'] = $resJson;
                $c['completed_at'] = $nowIso;
                $found = true;
                break;
            }
        }
        $this->saveJson($data);
        return $found;
    }

    public function listRecentInvestmentCommands(int $limit = 15): array
    {
        $limit = min(max(1, $limit), 50);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM investment_commands ORDER BY id DESC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_slice(array_reverse($data['investment_commands'] ?? []), 0, $limit);
        }
        return array_map(fn($r) => $this->formatInvestmentCommandRow($r), $rows);
    }

    // =====================================================================
    // HEDGE TRADING SNAPSHOT & COMMAND QUEUE
    // =====================================================================

    public function saveHedgeSnapshot(array $snapshot): void
    {
        $this->setSetting('hedge_live_json', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function getHedgeSnapshot(): array
    {
        $raw = $this->getSetting('hedge_live_json');
        if ($raw) {
            $d = json_decode($raw, true);
            if (is_array($d)) {
                return $d;
            }
        }
        return [
            'magic_number' => 840001,
            'hedge_budget_usd' => 0.0,
            'allocated_usd' => 0.0,
            'remaining_usd' => 0.0,
            'units' => [],
            'positions' => [],
            'closed_trades' => [],
            'alerts' => [],
            'last_scan' => [],
            'analytics' => [],
            'updated_at' => null,
        ];
    }

    private function formatHedgeCommandRow(array $r): array
    {
        return $this->formatInvestmentCommandRow($r);
    }

    public function enqueueHedgeCommand(string $action, array $payload = []): array
    {
        $nowIso = gmdate('c');
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT INTO hedge_commands (action, payload_json, status, created_at)
                VALUES (:act, :p, 'PENDING', :ca)
            ");
            $stmt->execute([':act' => $action, ':p' => $payloadJson, ':ca' => $nowIso]);
            $id = (int)$this->pdo->lastInsertId();
            $row = $this->pdo->query("SELECT * FROM hedge_commands WHERE id = $id")->fetch();
            return $this->formatHedgeCommandRow($row ?: ['id' => $id, 'action' => $action, 'payload_json' => $payloadJson, 'status' => 'PENDING', 'created_at' => $nowIso]);
        }

        $data = $this->loadJson();
        if (!isset($data['hedge_commands']) || !is_array($data['hedge_commands'])) {
            $data['hedge_commands'] = [];
        }
        $nextId = (int)($data['seq']['hedge_commands'] ?? 0) + 1;
        $data['seq']['hedge_commands'] = $nextId;
        $row = [
            'id' => $nextId,
            'action' => $action,
            'payload_json' => $payloadJson,
            'status' => 'PENDING',
            'message' => null,
            'result_json' => null,
            'created_at' => $nowIso,
            'completed_at' => null,
        ];
        $data['hedge_commands'][] = $row;
        $this->saveJson($data);
        return $this->formatHedgeCommandRow($row);
    }

    public function getPendingHedgeCommands(int $limit = 15): array
    {
        $limit = min(max(1, $limit), 50);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM hedge_commands WHERE status = 'PENDING' ORDER BY id ASC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_slice(
                array_values(array_filter($data['hedge_commands'] ?? [], fn($c) => ($c['status'] ?? '') === 'PENDING')),
                0,
                $limit
            );
        }
        return array_map(fn($r) => $this->formatHedgeCommandRow($r), $rows);
    }

    public function ackHedgeCommand(int $commandId, string $status, string $message = '', $result = null): bool
    {
        $nowIso = gmdate('c');
        $resJson = $result !== null ? json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $normStatus = in_array(strtoupper($status), ['DONE', 'FAILED'], true) ? strtoupper($status) : 'DONE';

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                UPDATE hedge_commands
                SET status = :st, message = :msg, result_json = :res, completed_at = :ca
                WHERE id = :id
            ");
            $stmt->execute([':st' => $normStatus, ':msg' => $message, ':res' => $resJson, ':ca' => $nowIso, ':id' => $commandId]);
            $this->pdo->exec("DELETE FROM hedge_commands WHERE status != 'PENDING' AND id NOT IN (SELECT id FROM hedge_commands ORDER BY id DESC LIMIT 50)");
            return $stmt->rowCount() > 0;
        }

        $data = $this->loadJson();
        $found = false;
        foreach ($data['hedge_commands'] as &$c) {
            if ((int)$c['id'] === $commandId) {
                $c['status'] = $normStatus;
                $c['message'] = $message;
                $c['result_json'] = $resJson;
                $c['completed_at'] = $nowIso;
                $found = true;
                break;
            }
        }
        $this->saveJson($data);
        return $found;
    }

    public function listRecentHedgeCommands(int $limit = 15): array
    {
        $limit = min(max(1, $limit), 50);
        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("SELECT * FROM hedge_commands ORDER BY id DESC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } else {
            $data = $this->loadJson();
            $rows = array_slice(array_reverse($data['hedge_commands'] ?? []), 0, $limit);
        }
        return array_map(fn($r) => $this->formatHedgeCommandRow($r), $rows);
    }

    public function resetVpsHistory(bool $includeBacktests = false): array
    {
        $backupFile = null;
        $cleared = [];

        if ($this->isSqlite()) {
            $backupDir = STORAGE_DIR . '/backups';
            if (!is_dir($backupDir)) {
                @mkdir($backupDir, 0755, true);
            }
            if (is_file(SQLITE_PATH)) {
                try {
                    $this->pdo->exec('PRAGMA wal_checkpoint(TRUNCATE);');
                } catch (Throwable $e) {
                }
                $dest = $backupDir . '/web_db_backup_' . gmdate('Ymd_His') . '.sqlite';
                if (@copy(SQLITE_PATH, $dest)) {
                    $backupFile = basename($dest);
                }
            }

            $tables = [
                'state_intervals',
                'monthly_archives',
                'energy_daily',
                'month_metrics',
                'downtime_logs',
            ];
            foreach ($tables as $t) {
                $cnt = (int)$this->pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();
                $this->pdo->exec("DELETE FROM {$t}");
                $cleared[$t] = $cnt;
            }
            foreach (['commands', 'algo_commands', 'manual_commands', 'investment_commands', 'hedge_commands'] as $ct) {
                $cnt = (int)$this->pdo->query("SELECT COUNT(*) FROM {$ct} WHERE status != 'PENDING'")->fetchColumn();
                $this->pdo->exec("DELETE FROM {$ct} WHERE status != 'PENDING'");
                $cleared[$ct] = $cnt;
            }
            if ($includeBacktests) {
                $cnt = (int)$this->pdo->query("SELECT COUNT(*) FROM backtest_jobs")->fetchColumn();
                $this->pdo->exec("DELETE FROM backtest_jobs");
                $cleared['backtest_jobs'] = $cnt;
            }
        } else {
            $data = $this->loadJson();
            foreach (['state_intervals', 'monthly_archives', 'energy_daily', 'month_metrics', 'downtime_logs'] as $k) {
                $cleared[$k] = is_array($data[$k] ?? null) ? count($data[$k]) : 0;
                $data[$k] = [];
            }
            $this->saveJson($data);
        }

        // Reset console log cache cleanly
        $this->setSetting('backend_logs_json', json_encode([
            'entries' => [],
            'error_count_15m' => 0,
            'error_count_total' => 0,
            'warning_count_total' => 0,
            'last_error' => null,
            'updated_at' => gmdate('c'),
        ], JSON_UNESCAPED_SLASHES));

        return [
            'backup_file' => $backupFile,
            'cleared' => $cleared,
            'preserved' => [
                'admins', 'sessions', 'settings', 'live_snapshot',
                'strategies', 'risk_models', 'daily_drawdown_models',
                'position_sizers', 'market_analysis_models', 'mt5_symbols',
                'algo_clients', 'capital_ledger', 'monthly_pnl_statements',
            ],
        ];
    }

    // ---------- Permanent Monthly PnL Statements Archive (Auto-Saved on 1st of Every Month) ----------
    public function saveMonthlyPnlStatement(array $row): void
    {
        $mk = trim((string)($row['month_key'] ?? ''));
        if ($mk === '') {
            return;
        }
        $nowIso = gmdate('c');
        $dailyJson = json_encode($row['daily_breakdown'] ?? [], JSON_UNESCAPED_SLASHES);

        if ($this->isSqlite()) {
            $stmt = $this->pdo->prepare("
                INSERT OR REPLACE INTO monthly_pnl_statements (
                    month_key, month_label, realized_pnl, payouts_taken, net_retained,
                    trades, wins, losses, win_rate_pct,
                    algo_pnl, manual_pnl, investment_pnl, hedge_pnl,
                    daily_json, archived_at
                ) VALUES (
                    :mk, :ml, :rp, :pt, :nr,
                    :tr, :w, :l, :wr,
                    :ap, :mp, :ip, :hp,
                    :dj, :at
                )
            ");
            $stmt->execute([
                ':mk' => $mk,
                ':ml' => (string)($row['month_label'] ?? $mk),
                ':rp' => round((float)($row['realized_pnl'] ?? 0.0), 2),
                ':pt' => round((float)($row['payouts_taken'] ?? 0.0), 2),
                ':nr' => round((float)($row['net_retained_usd'] ?? 0.0), 2),
                ':tr' => (int)($row['trades'] ?? 0),
                ':w' => (int)($row['wins'] ?? 0),
                ':l' => (int)($row['losses'] ?? 0),
                ':wr' => round((float)($row['win_rate_pct'] ?? 0.0), 1),
                ':ap' => round((float)($row['by_desk']['algo'] ?? 0.0), 2),
                ':mp' => round((float)($row['by_desk']['manual'] ?? 0.0), 2),
                ':ip' => round((float)($row['by_desk']['investment'] ?? 0.0), 2),
                ':hp' => round((float)($row['by_desk']['hedge'] ?? 0.0), 2),
                ':dj' => $dailyJson,
                ':at' => $nowIso,
            ]);
            return;
        }

        $data = $this->loadJson();
        if (!isset($data['monthly_pnl_statements']) || !is_array($data['monthly_pnl_statements'])) {
            $data['monthly_pnl_statements'] = [];
        }
        $data['monthly_pnl_statements'][$mk] = array_merge($row, ['archived_at' => $nowIso]);
        $this->saveJson($data);
    }

    public function listMonthlyPnlStatements(): array
    {
        if ($this->isSqlite()) {
            $rows = $this->pdo->query("SELECT * FROM monthly_pnl_statements ORDER BY month_key DESC")->fetchAll();
            $out = [];
            foreach ($rows as $r) {
                $daily = !empty($r['daily_json']) ? json_decode((string)$r['daily_json'], true) : [];
                $real = round((float)$r['realized_pnl'], 2);
                $pay = round((float)$r['payouts_taken'], 2);
                $out[(string)$r['month_key']] = [
                    'key' => (string)$r['month_key'],
                    'label' => (string)$r['month_label'],
                    'realized_pnl' => $real,
                    'payouts_taken' => $pay,
                    'payout_eligible_usd' => round(max(0.0, $real - $pay), 2),
                    'net_retained_usd' => round((float)$r['net_retained'], 2),
                    'trades' => (int)$r['trades'],
                    'wins' => (int)$r['wins'],
                    'losses' => (int)$r['losses'],
                    'win_rate_pct' => round((float)$r['win_rate_pct'], 1),
                    'by_desk' => [
                        'algo' => round((float)$r['algo_pnl'], 2),
                        'manual' => round((float)$r['manual_pnl'], 2),
                        'investment' => round((float)$r['investment_pnl'], 2),
                        'hedge' => round((float)$r['hedge_pnl'], 2),
                    ],
                    'daily_breakdown' => is_array($daily) ? $daily : [],
                    'archived' => true,
                    'archived_at' => (string)$r['archived_at'],
                ];
            }
            return $out;
        }
        $data = $this->loadJson();
        return is_array($data['monthly_pnl_statements'] ?? null) ? $data['monthly_pnl_statements'] : [];
    }
}
