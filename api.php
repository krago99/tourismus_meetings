<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

define('DATA_DIR', __DIR__ . '/data');

define('DB_FILE', dbFile());

function dbFile(): string
{
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0775, true)) {
        fail('Datenverzeichnis konnte nicht erstellt werden', 500);
    }
    $lock = DATA_DIR . '/config.php';
    if (is_file($lock) && preg_match("/'db'\s*=>\s*'([a-f0-9]{16})'/", (string)file_get_contents($lock), $m)) {
        return DATA_DIR . '/meetings_' . $m[1] . '.db';
    }
    $suffix = bin2hex(random_bytes(8));
    @file_put_contents($lock, "<?php return ['db' => '$suffix'];\n");
    @chmod($lock, 0640);
    return DATA_DIR . '/meetings_' . $suffix . '.db';
}

function respond(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $msg, int $code = 400): void
{
    respond(['ok' => false, 'error' => $msg], $code);
}

function db(): PDO
{
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0775, true)) {
        fail('Datenverzeichnis konnte nicht erstellt werden', 500);
    }
    try {
        $pdo = new PDO('sqlite:' . DB_FILE);
    } catch (Throwable $e) {
        fail('Datenbank nicht erreichbar', 500);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA busy_timeout=5000');
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL,
        name TEXT NOT NULL DEFAULT "",
        email TEXT NOT NULL DEFAULT "",
        role TEXT NOT NULL DEFAULT "viewer",
        created_at TEXT NOT NULL DEFAULT ""
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS meetings (
        id TEXT PRIMARY KEY,
        title TEXT NOT NULL DEFAULT "",
        date TEXT NOT NULL DEFAULT "",
        payload TEXT NOT NULL,
        updated_by TEXT NOT NULL DEFAULT "",
        updated_at TEXT NOT NULL DEFAULT ""
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT NOT NULL
    )');
    return $pdo;
}

function body(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw ?: '', true);
    return is_array($d) ? $d : [];
}

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $u = user();
    if (!$u) {
        fail('Nicht angemeldet', 401);
    }
    return $u;
}

function requireRole(array $roles): array
{
    $u = requireLogin();
    if (!in_array($u['role'], $roles, true)) {
        fail('Keine Berechtigung für diese Aktion', 403);
    }
    return $u;
}

function defaultSettings(): array
{
    return [
        'org' => 'Tourismusverein',
        'location' => '',
        'leader' => '',
        'minutes' => 'Anita',
        'participants' => [],
    ];
}

function loadSettings(PDO $pdo): array
{
    $row = $pdo->query("SELECT value FROM settings WHERE key = 'app'")->fetch();
    if (!$row) {
        return defaultSettings();
    }
    $s = json_decode($row['value'], true);
    return is_array($s) ? array_merge(defaultSettings(), $s) : defaultSettings();
}

function publicUser(array $u): array
{
    return [
        'id' => (int)$u['id'],
        'username' => $u['username'],
        'name' => $u['name'],
        'email' => $u['email'],
        'role' => $u['role'],
    ];
}

$pdo = db();
$action = $_GET['action'] ?? '';

switch ($action) {

    case 'status': {
        $n = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $u = user();
        respond([
            'ok' => true,
            'server' => true,
            'setupNeeded' => $n === 0,
            'user' => $u ? publicUser($u) : null,
        ]);
    }

    case 'setup': {
        $n = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($n > 0) {
            fail('Einrichtung bereits abgeschlossen – bitte anmelden', 403);
        }
        $b = body();
        $username = trim((string)($b['username'] ?? ''));
        $password = (string)($b['password'] ?? '');
        $name = trim((string)($b['name'] ?? ''));
        $email = trim((string)($b['email'] ?? ''));
        if (mb_strlen($username) < 3) {
            fail('Benutzername muss mindestens 3 Zeichen haben');
        }
        if (mb_strlen($password) < 8) {
            fail('Passwort muss mindestens 8 Zeichen haben');
        }
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, name, email, role, created_at) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name !== '' ? $name : $username, $email, 'admin', date('Y-m-d H:i:s')]);
        $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'username' => $username, 'name' => $name !== '' ? $name : $username, 'email' => $email, 'role' => 'admin'];
        respond(['ok' => true, 'user' => publicUser($_SESSION['user'])]);
    }

    case 'login': {
        $b = body();
        $username = trim((string)($b['username'] ?? ''));
        $password = (string)($b['password'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? COLLATE NOCASE');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) {
            usleep(300000);
            fail('Benutzername oder Passwort falsch', 401);
        }
        $_SESSION['user'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];
        respond(['ok' => true, 'user' => publicUser($_SESSION['user'])]);
    }

    case 'logout': {
        $_SESSION = [];
        session_destroy();
        respond(['ok' => true]);
    }

    case 'data': {
        requireLogin();
        $settings = loadSettings($pdo);
        $meetings = [];
        $rows = $pdo->query('SELECT id, title, date, payload, updated_by, updated_at FROM meetings ORDER BY date DESC, rowid DESC')->fetchAll();
        foreach ($rows as $r) {
            $payload = json_decode($r['payload'], true);
            if (is_array($payload)) {
                $meetings[] = ['id' => $r['id'], 'title' => $r['title'], 'date' => $r['date'], 'updated_by' => $r['updated_by'], 'updated_at' => $r['updated_at'], 'payload' => $payload];
            }
        }
        respond(['ok' => true, 'settings' => $settings, 'meetings' => $meetings]);
    }

    case 'saveMeeting': {
        $u = requireRole(['admin', 'editor']);
        $b = body();
        $m = $b['meeting'] ?? null;
        if (!is_array($m) || !isset($m['id']) || !is_string($m['id']) || $m['id'] === '') {
            fail('Ungültige Sitzungsdaten');
        }
        $id = $m['id'];
        $title = mb_substr((string)($m['title'] ?? ''), 0, 200);
        $date = (string)($m['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('INSERT INTO meetings (id, title, date, payload, updated_by, updated_at) VALUES (?,?,?,?,?,?)
            ON CONFLICT(id) DO UPDATE SET title = excluded.title, date = excluded.date, payload = excluded.payload, updated_by = excluded.updated_by, updated_at = excluded.updated_at');
        $stmt->execute([$id, $title, $date, json_encode($m, JSON_UNESCAPED_UNICODE), $u['username'], $now]);
        $stmt->execute([$id, $title, $date, json_encode($m, JSON_UNESCAPED_UNICODE), $u['username']]);
        respond(['ok' => true, 'id' => $id]);
    }

    case 'deleteMeeting': {
        requireRole(['admin', 'editor']);
        $b = body();
        $id = (string)($b['id'] ?? '');
        if ($id === '') {
            fail('Sitzungs-ID fehlt');
        }
        $stmt = $pdo->prepare('DELETE FROM meetings WHERE id = ?');
        $stmt->execute([$id]);
        respond(['ok' => true]);
    }

    case 'saveSettings': {
        requireRole(['admin']);
        $b = body();
        $s = $b['settings'] ?? null;
        if (!is_array($s)) {
            fail('Ungültige Einstellungen');
        }
        $clean = array_merge(defaultSettings(), $s);
        $stmt = $pdo->prepare("INSERT INTO settings (key, value) VALUES ('app', ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value");
        $stmt->execute([json_encode($clean, JSON_UNESCAPED_UNICODE)]);
        respond(['ok' => true, 'settings' => $clean]);
    }

    case 'importData': {
        $u = requireRole(['admin']);
        $b = body();
        if (!isset($b['settings']) || !isset($b['meetings']) || !is_array($b['meetings'])) {
            fail('Ungültige Sicherungsdatei');
        }
        $pdo->beginTransaction();
        try {
            $clean = array_merge(defaultSettings(), $b['settings']);
            $stmt = $pdo->prepare("INSERT INTO settings (key, value) VALUES ('app', ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value");
            $stmt->execute([json_encode($clean, JSON_UNESCAPED_UNICODE)]);
            $pdo->exec('DELETE FROM meetings');
            $stmt = $pdo->prepare('INSERT INTO meetings (id, title, date, payload, updated_by, updated_at) VALUES (?,?,?,?,?,?)');
            $now = date('Y-m-d H:i:s');
            foreach ($b['meetings'] as $m) {
                if (!is_array($m) || !isset($m['id'])) {
                    continue;
                }
                $date = (string)($m['date'] ?? '');
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                    $date = '';
                }
                $stmt->execute([(string)$m['id'], mb_substr((string)($m['title'] ?? ''), 0, 200), $date, json_encode($m, JSON_UNESCAPED_UNICODE), $u['username'], $now]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            fail('Import fehlgeschlagen', 500);
        }
        respond(['ok' => true]);
    }

    case 'users': {
        requireRole(['admin']);
        $rows = $pdo->query('SELECT id, username, name, email, role FROM users ORDER BY username COLLATE NOCASE')->fetchAll();
        respond(['ok' => true, 'users' => $rows]);
    }

    case 'saveUsers': {
        $me = requireRole(['admin']);
        $b = body();
        $users = $b['users'] ?? null;
        if (!is_array($users)) {
            fail('Ungültige Benutzerdaten');
        }
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('INSERT INTO users (username, password_hash, name, email, role) VALUES (?,?,?,?,?)');
            $upd = $pdo->prepare('UPDATE users SET username = ?, name = ?, email = ?, role = ? WHERE id = ?');
            $pw = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            foreach ($users as $u) {
                if (!is_array($u)) {
                    continue;
                }
                $username = trim((string)($u['username'] ?? ''));
                $name = trim((string)($u['name'] ?? ''));
                $email = trim((string)($u['email'] ?? ''));
                $role = in_array($u['role'] ?? '', ['admin', 'editor', 'viewer'], true) ? $u['role'] : 'viewer';
                if (mb_strlen($username) < 3) {
                    throw new RuntimeException('Benutzername muss mindestens 3 Zeichen haben: ' . $username);
                }
                if ((int)($u['id'] ?? 0) > 0) {
                    $id = (int)$u['id'];
                    if ($id === (int)$me['id'] && $role !== 'admin') {
                        throw new RuntimeException('Die eigene Admin-Rolle kann nicht entfernt werden');
                    }
                    $upd->execute([$username, $name, $email, $role, $id]);
                    $password = (string)($u['password'] ?? '');
                    if ($password !== '') {
                        if (mb_strlen($password) < 8) {
                            throw new RuntimeException('Passwort muss mindestens 8 Zeichen haben: ' . $username);
                        }
                        $pw->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                    }
                } else {
                    $password = (string)($u['password'] ?? '');
                    if (mb_strlen($password) < 8) {
                        throw new RuntimeException('Neue Benutzer brauchen ein Passwort mit mindestens 8 Zeichen: ' . $username);
                    }
                    $ins->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name !== '' ? $name : $username, $email, $role]);
                }
            }
            $nAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if ($nAdmins === 0) {
                throw new RuntimeException('Es muss mindestens ein Administrator bestehen');
            }
            $pdo->commit();
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            fail($e->getMessage());
        } catch (PDOException $e) {
            $pdo->rollBack();
            fail('Speichern fehlgeschlagen – ist der Benutzername bereits vergeben?', 409);
        }
        respond(['ok' => true]);
    }

    case 'deleteUser': {
        $me = requireRole(['admin']);
        $b = body();
        $id = (int)($b['id'] ?? 0);
        if ($id <= 0) {
            fail('Benutzer-ID fehlt');
        }
        if ($id === (int)$me['id']) {
            fail('Sie können sich nicht selbst löschen');
        }
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $nAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($nAdmins === 0) {
            fail('Es muss mindestens ein Administrator bestehen – Benutzer wurde nicht gelöscht', 409);
        }
        respond(['ok' => true]);
    }

    default:
        fail('Unbekannte Aktion', 404);
}
