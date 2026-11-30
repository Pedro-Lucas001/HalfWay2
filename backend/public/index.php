<?php
declare(strict_types=1);

// PSR-4 autoloader leve sem necessidade de composer install
spl_autoload_register(static function (string $class): void {
    $prefix = 'HalfWay2\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = dirname(__DIR__) . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use HalfWay2\Config\Database;
use HalfWay2\Config\Env;
use HalfWay2\Controllers\AuthController;
use HalfWay2\Controllers\ChatbotController;
use HalfWay2\Controllers\CompanyController;
use HalfWay2\Controllers\ItemController;
use HalfWay2\Controllers\MetricsController;
use HalfWay2\Controllers\ServiceController;
use HalfWay2\Security\Auth;

Env::load(dirname(__DIR__) . '/.env');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function sendJson(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

try {
    // Inicializa banco e seed na primeira requisicao
    Database::connection();

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $query = $_GET;
    if (!empty($query['__path']) && is_string($query['__path'])) {
        $uriPath = parse_url($query['__path'], PHP_URL_PATH) ?: '/';
        unset($query['__path']);
    } else {
        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    }
    $uriPath = rtrim($uriPath, '/') ?: '/';

    // Remove eventual prefixo /backend/public caso rodando sob XAMPP/Apache
    $uriPath = preg_replace('#^.*/public#', '', $uriPath) ?: '/';
    if ($uriPath === '' || $uriPath === '/api/index.php') {
        $uriPath = '/api/health';
    }

    $body = readJsonBody();
    $user = Auth::currentUser();

    // Health check
    if ($uriPath === '/api/health' || $uriPath === '/') {
        sendJson(200, [
            'app' => 'HalfWay2 API',
            'status' => 'ok',
            'php_version' => PHP_VERSION,
            'db_driver' => Database::driver(),
        ]);
    }

    // Autenticacao
    if ($uriPath === '/api/auth/login' && $method === 'POST') {
        $res = (new AuthController())->login($body);
        sendJson($res['status'], $res['data']);
    }
    if ($uriPath === '/api/auth/register' && $method === 'POST') {
        $res = (new AuthController())->register($body);
        sendJson($res['status'], $res['data']);
    }
    if ($uriPath === '/api/auth/me' && $method === 'GET') {
        $res = (new AuthController())->me($user);
        sendJson($res['status'], $res['data']);
    }

    // Metricas publicas/autenticadas
    if ($uriPath === '/api/stats' && $method === 'GET') {
        $res = (new MetricsController())->stats();
        sendJson($res['status'], $res['data']);
    }

    // Empresas (leitura publica para tela de registro/feed; escrita autenticada)
    if ($uriPath === '/api/companies') {
        $ctrl = new CompanyController();
        if ($method === 'GET') {
            $res = $ctrl->index($query);
            sendJson($res['status'], $res['data']);
        }
        if ($method === 'POST') {
            if (!$user) {
                sendJson(401, ['error' => 'Autenticacao obrigatoria para cadastrar empresa.']);
            }
            $res = $ctrl->store($body, $user);
            sendJson($res['status'], $res['data']);
        }
    }
    if (preg_match('#^/api/companies/(\d+)$#', $uriPath, $m)) {
        if (!$user) {
            sendJson(401, ['error' => 'Autenticacao obrigatoria.']);
        }
        $ctrl = new CompanyController();
        $id = (int) $m[1];
        if ($method === 'PUT' || $method === 'PATCH') {
            $res = $ctrl->update($id, $body);
            sendJson($res['status'], $res['data']);
        }
        if ($method === 'DELETE') {
            $res = $ctrl->destroy($id);
            sendJson($res['status'], $res['data']);
        }
    }

    // CRUD (Itens): Vagas (/api/items ou alias /api/vagas)
    if ($uriPath === '/api/items' || $uriPath === '/api/vagas') {
        $ctrl = new ItemController();
        if ($method === 'GET') {
            $res = $ctrl->index($query);
            sendJson($res['status'], $res['data']);
        }
        if ($method === 'POST') {
            if (!$user) {
                sendJson(401, ['error' => 'Autenticacao obrigatoria para criar vaga (item).']);
            }
            $res = $ctrl->store($body, $user);
            sendJson($res['status'], $res['data']);
        }
    }
    if (preg_match('#^/api/(?:items|vagas)/(\d+)$#', $uriPath, $m)) {
        $ctrl = new ItemController();
        $id = (int) $m[1];
        if ($method === 'GET') {
            $res = $ctrl->show($id);
            sendJson($res['status'], $res['data']);
        }
        if (!$user) {
            sendJson(401, ['error' => 'Autenticacao obrigatoria.']);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $res = $ctrl->update($id, $body);
            sendJson($res['status'], $res['data']);
        }
        if ($method === 'DELETE') {
            $res = $ctrl->destroy($id);
            sendJson($res['status'], $res['data']);
        }
    }

    // CRUD (Servicos): Recrutamento & Carreira (/api/services ou alias /api/servicos)
    if ($uriPath === '/api/services' || $uriPath === '/api/servicos') {
        $ctrl = new ServiceController();
        if ($method === 'GET') {
            $res = $ctrl->index($query);
            sendJson($res['status'], $res['data']);
        }
        if ($method === 'POST') {
            if (!$user) {
                sendJson(401, ['error' => 'Autenticacao obrigatoria para criar servico.']);
            }
            $res = $ctrl->store($body, $user);
            sendJson($res['status'], $res['data']);
        }
    }
    if (preg_match('#^/api/(?:services|servicos)/(\d+)$#', $uriPath, $m)) {
        $ctrl = new ServiceController();
        $id = (int) $m[1];
        if ($method === 'GET') {
            $res = $ctrl->show($id);
            sendJson($res['status'], $res['data']);
        }
        if (!$user) {
            sendJson(401, ['error' => 'Autenticacao obrigatoria.']);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $res = $ctrl->update($id, $body);
            sendJson($res['status'], $res['data']);
        }
        if ($method === 'DELETE') {
            $res = $ctrl->destroy($id);
            sendJson($res['status'], $res['data']);
        }
    }

    // Chatbot IA & RPA
    if ($uriPath === '/api/chatbot/message' && $method === 'POST') {
        $res = (new ChatbotController())->message($body, $user);
        sendJson($res['status'], $res['data'] ?? ['error' => $res['error'] ?? 'Erro no chatbot.']);
    }
    if ($uriPath === '/api/chatbot/history' && $method === 'GET') {
        $res = (new ChatbotController())->history($query);
        sendJson($res['status'], $res['data']);
    }
    if ($uriPath === '/api/chatbot/reset' && $method === 'POST') {
        $res = (new ChatbotController())->reset($body);
        sendJson($res['status'], $res['data']);
    }
    if ($uriPath === '/api/chatbot/telemetry' && $method === 'GET') {
        $res = (new ChatbotController())->logs();
        sendJson($res['status'], $res['data']);
    }
    if ($uriPath === '/api/chatbot/rpa' && $method === 'POST') {
        if (!$user) {
            sendJson(401, ['error' => 'Autenticacao obrigatoria para disparar automacao RPA.']);
        }
        $res = (new ChatbotController())->triggerRpa($body, $user);
        sendJson($res['status'], $res['data']);
    }

    sendJson(404, ['error' => 'Endpoint nao encontrado.', 'path' => $uriPath]);
} catch (\Throwable $e) {
    $debug = strtolower(Env::get('APP_DEBUG', 'true')) === 'true';
    sendJson(500, [
        'error' => 'Erro interno no servidor PHP.',
        'detail' => $debug ? $e->getMessage() : null,
    ]);
}
