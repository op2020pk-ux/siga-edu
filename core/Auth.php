<?php
// /opt/lampp/htdocs/siga-edu/core/Auth.php
class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function user(): ?array
    {
        self::startSession();
        return $_SESSION['siga_user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(PDO $pdo, string $login, string $password): array
    {
        $stmt = $pdo->prepare(
            "SELECT u.*, r.nombre_rol, r.nivel_acceso
             FROM usuarios u
             LEFT JOIN roles r ON r.id = u.rol_id
             WHERE u.email = :email OR u.cedula = :cedula
             LIMIT 1"
        );
        $stmt->execute(['email' => $login, 'cedula' => $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            return ['ok' => false, 'message' => 'Credenciales inválidas.'];
        }

        if ($user['estado_cuenta'] === 'pendiente_aprobacion') {
            return ['ok' => false, 'message' => 'Tu cuenta está pendiente de aprobación por el personal autorizado.'];
        }

        if ($user['estado_cuenta'] !== 'activo') {
            return ['ok' => false, 'message' => 'Tu cuenta no está activa (estado: ' . $user['estado_cuenta'] . ').'];
        }

        $upd = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id");
        $upd->execute(['id' => $user['id']]);

        self::startSession();
        unset($user['password']);
        $_SESSION['siga_user'] = $user;

        return ['ok' => true, 'message' => 'Sesión iniciada correctamente.'];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}