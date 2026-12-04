<?php
// /opt/lampp/htdocs/siga-edu/core/Rbac.php
class Rbac
{
    public static function can(PDO $pdo, ?array $user, string $permissionCode): bool
    {
        if (!$user) {
            return false;
        }
        if ((int)($user['nivel_acceso'] ?? 0) >= 100) {
            return true;
        }
        $rolId = (int)($user['rol_id'] ?? 0);
        if ($rolId <= 0) {
            return false;
        }
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM rol_permiso rp
             INNER JOIN permisos p ON p.id = rp.permiso_id
             WHERE rp.rol_id = :rol_id AND p.codigo_permiso = :code"
        );
        $stmt->execute(['rol_id' => $rolId, 'code' => $permissionCode]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public static function requirePermission(PDO $pdo, ?array $user, string $permissionCode): void
    {
        if (!self::can($pdo, $user, $permissionCode)) {
            http_response_code(403);
            echo '<div class="alert alert-error">Acceso denegado: falta el permiso <strong>' . htmlspecialchars($permissionCode) . '</strong>.</div>';
            exit;
        }
    }
}