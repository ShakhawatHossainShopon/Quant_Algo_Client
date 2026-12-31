<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-VPS-Key');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/Mt5Controller.php';
require_once __DIR__ . '/controllers/VpsController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/RiskModelController.php';
require_once __DIR__ . '/controllers/StrategyController.php';
require_once __DIR__ . '/controllers/MarketAnalysisController.php';
require_once __DIR__ . '/controllers/DailyDrawdownController.php';
require_once __DIR__ . '/controllers/PositionSizerController.php';
require_once __DIR__ . '/controllers/BacktestController.php';
require_once __DIR__ . '/controllers/AlgoClientController.php';
require_once __DIR__ . '/controllers/ManualTradeController.php';
require_once __DIR__ . '/controllers/CapitalController.php';
require_once __DIR__ . '/controllers/InvestmentController.php';
require_once __DIR__ . '/controllers/HedgeController.php';
require_once __DIR__ . '/controllers/BarWatchController.php';
require_once __DIR__ . '/controllers/NotificationController.php';
require_once __DIR__ . '/controllers/ManualWorkspaceController.php';

function json_response(bool $success, $data = null, string $message = 'OK', int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function get_header_ci(string $name): ?string {
    $target = strtolower($name);
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower((string)$k) === $target) {
                return trim((string)$v);
            }
        }
    }
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (!empty($_SERVER[$serverKey])) {
        return trim((string)$_SERVER[$serverKey]);
    }
    $redirKey = 'REDIRECT_' . $serverKey;
    if (!empty($_SERVER[$redirKey])) {
        return trim((string)$_SERVER[$redirKey]);
    }
    return null;
}

function get_bearer_token(array $body = []): ?string {
    $auth = get_header_ci('Authorization');
    if ($auth && preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
        return trim($m[1]);
    }
    if (!empty($body['token']) && is_string($body['token'])) {
        return trim($body['token']);
    }
    if (!empty($_GET['token']) && is_string($_GET['token'])) {
        return trim($_GET['token']);
    }
    return null;
}

function require_admin(Database $db, array $body = []): array {
    $token = get_bearer_token($body);
    $admin = $db->getAdminByToken($token);
    if (!$admin) {
        json_response(false, null, 'Unauthorized', 401);
    }
    return $admin;
}

try {
    $db = Database::getInstance();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = preg_replace('#^/api(?:/index\.php)?#', '', $uriPath);
    $path = '/' . trim((string)$path, '/');
    $body = read_json_body();

    $authCtrl = new AuthController($db);
    $mt5Ctrl = new Mt5Controller($db);
    $vpsCtrl = new VpsController($db);
    $adminCtrl = new AdminController($db);
    $riskCtrl = new RiskModelController($db);
    $stratCtrl = new StrategyController($db);
    $maCtrl = new MarketAnalysisController($db);
    $ddCtrl = new DailyDrawdownController($db);
    $sizerCtrl = new PositionSizerController($db);
    $btCtrl = new BacktestController($db);
    $algoCtrl = new AlgoClientController($db);
    $manualCtrl = new ManualTradeController($db);
    $capitalCtrl = new CapitalController($db);
    $invCtrl = new InvestmentController($db);
    $hedgeCtrl = new HedgeController($db);
    $barWatchCtrl = new BarWatchController($db);
    $notifCtrl = new NotificationController($db);
    $manualWsCtrl = new ManualWorkspaceController($db);

    if (preg_match('#^/capital/ledger/(\d+)/confirm$#', $path, $m)) {
        if ($method === 'POST') {
            $body = read_json_body();
            require_admin($db, $body);
            $capitalCtrl->confirmLedgerPayout((int)$m[1]);
        }
    }
    if (preg_match('#^/capital/ledger/(\d+)$#', $path, $m)) {
        $entryId = (int)$m[1];
        if ($method === 'DELETE') {
            require_admin($db, $body);
            $capitalCtrl->deleteLedgerEntry($entryId);
        }
    }

    if (preg_match('#^/backtest/jobs/(\d+)$#', $path, $m)) {
        $jobId = (int)$m[1];
        if ($method === 'GET') {
            require_admin($db, $body);
            $btCtrl->getJob($jobId);
        } elseif ($method === 'DELETE') {
            require_admin($db, $body);
            $btCtrl->deleteJob($jobId);
        }
    }

    if (preg_match('#^/algo-clients/(\d+)(?:/(action|config))?$#', $path, $m)) {
        $clientId = (int)$m[1];
        $sub = $m[2] ?? '';
        if ($sub === '' && $method === 'GET') {
            require_admin($db, $body);
            $algoCtrl->getOne($clientId);
        } elseif ($sub === '' && $method === 'DELETE') {
            require_admin($db, $body);
            $algoCtrl->delete($clientId);
        } elseif ($sub === 'action' && $method === 'POST') {
            require_admin($db, $body);
            $algoCtrl->action($clientId, $body);
        } elseif ($sub === 'config' && $method === 'POST') {
            require_admin($db, $body);
            $algoCtrl->updateConfig($clientId, $body);
        }
    }

    switch ("$method $path") {
        // Auth routes
        case 'POST /auth/login':
            $authCtrl->login($body);
        case 'POST /auth/me':
            $authCtrl->me($body);
        case 'POST /auth/logout':
            $authCtrl->logout($body);

        // VPS routes
        case 'POST /vps/sync':
            $vpsCtrl->sync($body, get_header_ci('X-VPS-Key'));
        case 'POST /vps/command-result':
            $vpsCtrl->commandResult($body, get_header_ci('X-VPS-Key'));
        case 'GET /vps/status':
            $vpsCtrl->status();
        case 'GET /vps/logs':
            require_admin($db, $body);
            $vpsCtrl->logs();
        case 'POST /vps/mode':
            require_admin($db, $body);
            $vpsCtrl->setMode($body);
        case 'POST /vps/schedule':
            require_admin($db, $body);
            $vpsCtrl->setSchedule($body);
        case 'POST /vps/tariff':
            require_admin($db, $body);
            $vpsCtrl->setTariff($body);
        case 'POST /vps/reset-history':
            $vpsCtrl->resetHistory($body, get_header_ci('X-VPS-Key'));
        case 'GET /vps/command':
            require_admin($db, $body);
            $vpsCtrl->getCommand((int)($_GET['id'] ?? 0));

        // MT5 routes
        case 'GET /mt5/account':
            require_admin($db, $body);
            $mt5Ctrl->account();
        case 'GET /mt5/positions':
            require_admin($db, $body);
            $mt5Ctrl->positions();
        case 'GET /mt5/symbols':
            require_admin($db, $body);
            $mt5Ctrl->symbols();
        case 'POST /mt5/position/create':
            require_admin($db, $body);
            $mt5Ctrl->createPosition($body);
        case 'POST /mt5/position/close':
            require_admin($db, $body);
            $mt5Ctrl->closePosition($body);

        // Risk Model routes
        case 'GET /risk-models':
            require_admin($db, $body);
            $riskCtrl->listAll();
        case 'POST /risk-models/save':
            require_admin($db, $body);
            $riskCtrl->save($body);

        // Strategy routes
        case 'GET /strategies':
            require_admin($db, $body);
            $stratCtrl->listAll();
        case 'POST /strategies/save':
            require_admin($db, $body);
            $stratCtrl->save($body);

        // Market Analysis (Indicators / Drawing Templates) routes
        case 'GET /market-analysis':
            require_admin($db, $body);
            $maCtrl->listAll();
        case 'POST /market-analysis/save':
            require_admin($db, $body);
            $maCtrl->save($body);

        // Daily Drawdown routes
        case 'GET /daily-drawdown-models':
            require_admin($db, $body);
            $ddCtrl->listAll();
        case 'POST /daily-drawdown-models/save':
            require_admin($db, $body);
            $ddCtrl->save($body);

        // Position Sizer routes
        case 'GET /position-sizers':
            require_admin($db, $body);
            $sizerCtrl->listAll();
        case 'POST /position-sizers/save':
            require_admin($db, $body);
            $sizerCtrl->save($body);

        // Backtest routes
        case 'GET /backtest/jobs':
            require_admin($db, $body);
            $btCtrl->listJobs();
        case 'POST /backtest/jobs':
            require_admin($db, $body);
            $btCtrl->createJob($body);
        case 'POST /backtest/report':
            $btCtrl->report($body, get_header_ci('X-VPS-Key'));

        // Live Algo Client routes
        case 'GET /algo-clients':
            require_admin($db, $body);
            $algoCtrl->listAll();
        case 'GET /algo-clients/analytics':
            require_admin($db, $body);
            $algoCtrl->analytics();
        case 'POST /algo-clients':
            require_admin($db, $body);
            $algoCtrl->create($body);
        case 'POST /algo-clients/command-ack':
            $algoCtrl->commandAck($body, get_header_ci('X-VPS-Key'));

        // Manual Trade Desk routes
        case 'GET /manual-trade/snapshot':
            require_admin($db, $body);
            $manualCtrl->snapshot();
        case 'GET /manual-trade/pending':
            $manualCtrl->pendingCommands(get_header_ci('X-VPS-Key'));
        case 'GET /manual-trade/command':
            require_admin($db, $body);
            $manualCtrl->getCommand((int)($_GET['id'] ?? 0));
        case 'POST /manual-trade/command':
            require_admin($db, $body);
            $manualCtrl->enqueueCommand($body);
        case 'POST /manual-trade/command-ack':
            $manualCtrl->commandAck($body, get_header_ci('X-VPS-Key'));

        // Capital Allocation, Payouts & Analytics routes
        case 'GET /capital/overview':
            require_admin($db, $body);
            $capitalCtrl->overview();
        case 'POST /capital/budgets':
            require_admin($db, $body);
            $capitalCtrl->saveBudgets($body);
        case 'POST /capital/baseline':
            $me = require_admin($db, $body);
            $capitalCtrl->setBaseline($body, $me);
        case 'POST /capital/app-setup':
            require_admin($db, $body);
            $capitalCtrl->saveAppSetup($body);
        case 'POST /capital/default-ratio':
            require_admin($db, $body);
            $capitalCtrl->saveDefaultRatio($body);
        case 'POST /capital/prop-hypothesis':
            require_admin($db, $body);
            $capitalCtrl->savePropHypothesis($body);
        case 'POST /capital/drawdown-control':
            require_admin($db, $body);
            $capitalCtrl->saveDrawdownControl($body);
        case 'POST /capital/ledger':
            require_admin($db, $body);
            $capitalCtrl->addLedgerEntry($body);
        case 'POST /capital/bucket-to-reserve':
            require_admin($db, $body);
            $capitalCtrl->moveBucketToReserve($body);
        case 'GET /bar-watch':
            require_admin($db);
            $barWatchCtrl->getState();
        case 'POST /bar-watch':
            require_admin($db, $body);
            $barWatchCtrl->saveState($body);
        case 'GET /notifications':
            require_admin($db);
            $notifCtrl->listAll();
        case 'POST /notifications/read':
            require_admin($db, $body);
            $notifCtrl->markRead($body);
        case 'POST /notifications/clear':
            require_admin($db, $body);
            $notifCtrl->clear($body);

        // Portfolio Investment routes (Phase 1, 2, 3 & Analytics)
        case 'GET /investment/snapshot':
            require_admin($db, $body);
            $invCtrl->snapshot();
        case 'GET /investment/analytics':
            require_admin($db, $body);
            $invCtrl->analytics();
        case 'GET /investment/history':
            require_admin($db, $body);
            $invCtrl->history();
        case 'GET /investment/pending':
            $invCtrl->pendingCommands(get_header_ci('X-VPS-Key'));
        case 'POST /investment/command':
            require_admin($db, $body);
            $invCtrl->enqueueCommand($body);
        case 'POST /investment/review-checkin':
            require_admin($db, $body);
            $invCtrl->reviewCheckin($body);

        // Manual Daily Workspace (3:00 AM BDT auto-reset, Bias preserved)
        case 'GET /manual-workspace':
            require_admin($db, $body);
            $manualWsCtrl->getWorkspace();
        case 'POST /manual-workspace/asset':
            require_admin($db, $body);
            $manualWsCtrl->saveAsset($body);
        case 'POST /manual-workspace/status':
            require_admin($db, $body);
            $manualWsCtrl->updateStatus($body);
        case 'POST /manual-workspace/delete':
            require_admin($db, $body);
            $manualWsCtrl->deleteAsset($body);
        case 'POST /manual-workspace/reset-today':
            require_admin($db, $body);
            $manualWsCtrl->resetToday();
        case 'POST /investment/simulate':
            require_admin($db, $body);
            $invCtrl->simulate($body);
        case 'POST /investment/command-ack':
            $invCtrl->commandAck($body, get_header_ci('X-VPS-Key'));

        // Standalone Hedge Trading routes (Magic #840001)
        case 'GET /hedge/snapshot':
            require_admin($db, $body);
            $hedgeCtrl->snapshot();
        case 'GET /hedge/analytics':
            require_admin($db, $body);
            $hedgeCtrl->analytics();
        case 'GET /hedge/pending':
            $hedgeCtrl->pendingCommands(get_header_ci('X-VPS-Key'));
        case 'POST /hedge/command':
            require_admin($db, $body);
            $hedgeCtrl->enqueueCommand($body);
        case 'POST /hedge/simulate':
            require_admin($db, $body);
            $hedgeCtrl->simulate($body);
        case 'POST /hedge/command-ack':
            $hedgeCtrl->commandAck($body, get_header_ci('X-VPS-Key'));

        // Admin CRUD routes
        case 'GET /admin/list':
            require_admin($db, $body);
            $adminCtrl->listAll();
        case 'POST /admin/create':
            require_admin($db, $body);
            $adminCtrl->create($body);
        case 'POST /admin/update':
            require_admin($db, $body);
            $adminCtrl->update($body);
        case 'POST /admin/delete':
            $me = require_admin($db, $body);
            $adminCtrl->delete($body, (int)$me['id']);

        default:
            json_response(false, ['route' => "$method $path"], 'Endpoint not found', 404);
    }
} catch (Throwable $e) {
    json_response(false, null, 'Server error: ' . $e->getMessage(), 500);
}
