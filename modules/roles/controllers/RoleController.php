<?php
// /opt/lampp/htdocs/siga-edu/modules/roles/controllers/RoleController.php
class RoleController
{
    public static function listRoles(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'roles.ver');
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'create_role') {
            Rbac::requirePermission($pdo, $currentUser, 'roles.editar');
            $nombre = trim($_POST['nombre_rol'] ?? '');
            $desc = trim($_POST['descripcion'] ?? '');
            $nivel = (int)($_POST['nivel_acceso'] ?? 40);
            if ($nombre !== '') {
                $stmt = $pdo->prepare("INSERT INTO roles (nombre_rol, descripcion, nivel_acceso) VALUES (:n, :d, :lvl)");
                $stmt->execute(['n' => $nombre, 'd' => $desc, 'lvl' => $nivel]);
                $message = 'Rol creado correctamente.';
            }
        }

        $roles = $pdo->query("SELECT * FROM roles ORDER BY nivel_acceso DESC")->fetchAll(PDO::FETCH_ASSOC);
        return ['roles' => $roles, 'message' => $message];
    }

    public static function permissions(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'roles.ver');
        $message = null;
        $roleId = (int)($_GET['rol_id'] ?? $_POST['rol_id'] ?? 2);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'save_perms') {
            Rbac::requirePermission($pdo, $currentUser, 'roles.editar');
            $selected = array_map('intval', $_POST['permisos'] ?? []);
            $pdo->prepare("DELETE FROM rol_permiso WHERE rol_id = :r")->execute(['r' => $roleId]);
            $ins = $pdo->prepare("INSERT INTO rol_permiso (rol_id, permiso_id) VALUES (:r, :p)");
            foreach ($selected as $pid) {
                $ins->execute(['r' => $roleId, 'p' => $pid]);
            }
            $message = 'Permisos actualizados para el rol seleccionado.';
        }

        $roles = $pdo->query("SELECT * FROM roles ORDER BY nivel_acceso DESC")->fetchAll(PDO::FETCH_ASSOC);
        $permisos = $pdo->query("SELECT * FROM permisos ORDER BY modulo, accion")->fetchAll(PDO::FETCH_ASSOC);

        $stmtAssigned = $pdo->prepare("SELECT permiso_id FROM rol_permiso WHERE rol_id = :r");
        $stmtAssigned->execute(['r' => $roleId]);
        $assigned = array_map('intval', $stmtAssigned->fetchAll(PDO::FETCH_COLUMN));

        return [
            'roles' => $roles,
            'permisos' => $permisos,
            'assigned' => $assigned,
            'role_id' => $roleId,
            'message' => $message,
        ];
    }
}