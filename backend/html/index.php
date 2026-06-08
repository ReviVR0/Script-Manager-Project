<?php
session_start();

$appRoot = dirname(__DIR__);

require_once $appRoot . '/klasy/Baza.php';
require_once $appRoot . '/klasy/User.php';
require_once $appRoot . '/klasy/UserManager.php';
require_once $appRoot . '/klasy/Script.php';
require_once $appRoot . '/klasy/GameState.php';

$frontendOrigin = getenv('FRONTEND_ORIGIN') ?: 'http://localhost:8080';
header('Access-Control-Allow-Origin: ' . $frontendOrigin);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function jsonResponse($data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function currentUserId(Baza $db, UserManager $um): int {
    return $um->getLoggedInUser($db, session_id());
}

function requireLogin(Baza $db, UserManager $um): int {
    $userId = currentUserId($db, $um);
    if ($userId === -1) {
        jsonResponse(['error' => 'Musisz byc zalogowany.'], 401);
    }
    return $userId;
}

$db = new Baza(
    getenv('DB_HOST') ?: 'db',
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASSWORD') ?: 'root',
    getenv('DB_NAME') ?: 'users'
);
$um = new UserManager();

$method = $_SERVER['REQUEST_METHOD'];
$route = trim($_GET['route'] ?? '', '/');
$parts = $route === '' ? [] : explode('/', $route);

if ($route === 'auth/me' && $method === 'GET') {
    $userId = currentUserId($db, $um);
    jsonResponse(['loggedIn' => $userId !== -1, 'userId' => $userId]);
}

if ($route === 'auth/login' && $method === 'POST') {
    $data = readJsonBody();
    $userName = trim($data['userName'] ?? '');
    $passwd = trim($data['passwd'] ?? '');

    if (!User::validateUsername($userName)) {
        jsonResponse(['error' => 'Nazwa uzytkownika musi miec przynajmniej 5 znakow i zawierac tylko litery i cyfry.'], 422);
    }
    if (!User::validatePassword($passwd)) {
        jsonResponse(['error' => 'Haslo musi miec przynajmniej 5 znakow i zawierac przynajmniej jedna litere i jedna cyfre.'], 422);
    }

    $userId = $um->login($db, $userName, $passwd);
    if ($userId > 0) {
        jsonResponse(['message' => 'Zalogowano.', 'userId' => $userId]);
    }
    jsonResponse(['error' => 'Niepoprawna nazwa uzytkownika lub haslo.'], 401);
}

if ($route === 'auth/register' && $method === 'POST') {
    $data = readJsonBody();
    $userName = trim($data['userName'] ?? '');
    $passwd = trim($data['passwd'] ?? '');

    if (!User::validateUsername($userName)) {
        jsonResponse(['error' => 'Nazwa uzytkownika musi miec przynajmniej 5 znakow i zawierac tylko litery i cyfry.'], 422);
    }
    if (!User::validatePassword($passwd)) {
        jsonResponse(['error' => 'Haslo musi miec przynajmniej 5 znakow i zawierac przynajmniej jedna litere i jedna cyfre.'], 422);
    }
    if ($um->userExists($db, $userName)) {
        jsonResponse(['error' => 'Uzytkownik o tej nazwie juz istnieje.'], 409);
    }

    $user = new User($userName, $passwd);
    if ($user->saveDB($db)) {
        jsonResponse(['message' => 'Konto utworzone. Mozesz sie zalogowac.'], 201);
    }
    jsonResponse(['error' => 'Blad przy tworzeniu uzytkownika.'], 500);
}

if ($route === 'auth/logout' && $method === 'POST') {
    $um->logout($db);
    jsonResponse(['message' => 'Wylogowano.']);
}

if ($route === 'scripts' && $method === 'GET') {
    $userId = requireLogin($db, $um);
    $minChars = filter_input(INPUT_GET, 'minChars', FILTER_VALIDATE_INT);
    $maxChars = filter_input(INPUT_GET, 'maxChars', FILTER_VALIDATE_INT);
    $filterChar = trim($_GET['filterChar'] ?? '');
    $filterGameType = $_GET['filterGameType'] ?? null;
    $sort = $_GET['sort'] ?? 'last_used';

    $scripts = Script::getUserScripts(
        $db,
        $userId,
        ($minChars !== false && $minChars !== null && $minChars >= 0) ? $minChars : null,
        ($maxChars !== false && $maxChars !== null && $maxChars >= 0) ? $maxChars : null,
        $filterChar !== '' ? $filterChar : null,
        $sort,
        in_array($filterGameType, ['Full', 'Teensyville'], true) ? $filterGameType : null
    );

    jsonResponse(['scripts' => $scripts, 'shownCount' => count($scripts)]);
}

if ($route === 'scripts' && $method === 'POST') {
    $userId = requireLogin($db, $um);
    $data = readJsonBody();
    $name = trim($data['name'] ?? '');
    $json = trim($data['script_json'] ?? '');
    $gameType = $data['game_type'] ?? 'Full';
    if (!in_array($gameType, ['Full', 'Teensyville'], true)) {
        $gameType = 'Full';
    }

    if ($name === '') {
        jsonResponse(['error' => 'Nazwa skryptu nie moze byc pusta.'], 422);
    }
    if (json_decode($json, true) === null) {
        jsonResponse(['error' => 'Niepoprawny JSON skryptu.'], 422);
    }

    $script = new Script($userId, $name, $json, $gameType);
    if ($script->saveDB($db)) {
        jsonResponse(['message' => 'Dodano skrypt.'], 201);
    }
    jsonResponse(['error' => 'Blad zapisu skryptu.'], 500);
}

if (($parts[0] ?? '') === 'scripts' && isset($parts[1])) {
    $userId = requireLogin($db, $um);
    $scriptId = (int)$parts[1];

    if ($method === 'GET') {
        $script = Script::getById($db, $scriptId, $userId);
        if (!$script) {
            jsonResponse(['error' => 'Skrypt nie istnieje lub brak dostepu.'], 404);
        }
        if (isset($_GET['markUsed'])) {
            Script::markUsed($db, $scriptId, $userId);
        }
        jsonResponse(['script' => $script]);
    }

    if ($method === 'PUT') {
        $data = readJsonBody();
        $name = trim($data['name'] ?? '');
        $json = trim($data['script_json'] ?? '');
        $gameType = $data['game_type'] ?? 'Full';
        if (!in_array($gameType, ['Full', 'Teensyville'], true)) {
            $gameType = 'Full';
        }

        if ($name === '') {
            jsonResponse(['error' => 'Nazwa skryptu nie moze byc pusta.'], 422);
        }
        if (json_decode($json, true) === null) {
            jsonResponse(['error' => 'Niepoprawny JSON skryptu.'], 422);
        }

        $script = new Script($userId, $name, $json, $gameType);
        if ($script->updateDB($db, $scriptId)) {
            jsonResponse(['message' => 'Zapisano zmiany.']);
        }
        jsonResponse(['error' => 'Blad zapisu.'], 500);
    }

    if ($method === 'DELETE') {
        Script::deleteScript($db, $scriptId, $userId);
        jsonResponse(['message' => 'Usunieto skrypt.']);
    }
}

if ($route === 'game-states' && $method === 'GET') {
    $userId = requireLogin($db, $um);
    GameState::ensureTableExists($db);
    jsonResponse(['gameStates' => GameState::getAllByUser($db, $userId)]);
}

if ($route === 'game-states' && $method === 'POST') {
    $userId = requireLogin($db, $um);
    $data = readJsonBody();
    $stateJson = trim($data['state_json'] ?? '');
    $winningTeam = trim($data['winning_team'] ?? '');
    $parsed = json_decode($stateJson, true);

    if (!in_array($winningTeam, ['Good', 'Evil'], true)) {
        jsonResponse(['error' => 'Wybierz zwycieski zespol.'], 422);
    }
    if ($stateJson === '' || $parsed === null || !isset($parsed['players']) || !is_array($parsed['players'])) {
        jsonResponse(['error' => 'Niepoprawny JSON stanu gry.'], 422);
    }

    if (GameState::save($db, $userId, $stateJson, $winningTeam)) {
        jsonResponse(['message' => 'Zaimportowano stan gry.'], 201);
    }
    jsonResponse(['error' => 'Blad zapisu stanu gry.'], 500);
}

if (($parts[0] ?? '') === 'game-states' && isset($parts[1])) {
    $userId = requireLogin($db, $um);
    $gameStateId = (int)$parts[1];

    if ($method === 'PUT') {
        $gameState = GameState::getById($db, $gameStateId, $userId);
        if (!$gameState) {
            jsonResponse(['error' => 'Stan gry nie istnieje lub brak dostepu.'], 404);
        }
        $new = ($gameState->winning_team === 'Good') ? 'Evil' : 'Good';
        GameState::updateWinningTeam($db, $gameStateId, $userId, $new);
        jsonResponse(['message' => 'Zmieniono zwycieski zespol.', 'winning_team' => $new]);
    }

    if ($method === 'DELETE') {
        GameState::delete($db, $gameStateId, $userId);
        jsonResponse(['message' => 'Usunieto stan gry.']);
    }
}

if ($route === 'stats' && $method === 'GET') {
    $userId = requireLogin($db, $um);
    GameState::ensureTableExists($db);
    $stats = GameState::computeStats($db, $userId, $appRoot . '/Reminder/team.json');
    jsonResponse(['stats' => $stats]);
}

jsonResponse(['error' => 'Nie znaleziono endpointu.'], 404);
