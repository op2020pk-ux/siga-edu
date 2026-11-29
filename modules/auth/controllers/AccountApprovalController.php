<?php
// /opt/lampp/htdocs/siga-edu/modules/auth/controllers/AccountApprovalController.php
class AccountApprovalController
{
    public static function handle(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'auth.aprobar_cuentas');
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $targetUserId = (int)($_POST['usuario_id'] ?? 0);
            $decision = $_POST['decision'] ?? '';
            $rolId = (int)($_POST['rol_id'] ?? 5);

            if ($targetUserId > 0 && in_array($decision, ['aprobar', 'rechazar'], true)) {
                $nuevoEstado = $decision === 'aprobar' ? 'activo' : 'rechazado';
                $stmt = $pdo->prepare(
                    "UPDATE usuarios
                     SET estado_cuenta = :estado, rol_id = :rol_id, aprobado_por_id = :admin_id, fecha_aprobacion = NOW()
                     WHERE id = :id"
                );
                $stmt->execute([
                    'estado' => $nuevoEstado,
                    'rol_id' => $rolId,
                    'admin_id' => (int)$currentUser['id'],
                    'id' => $targetUserId,
                ]);
                $message = 'Cuenta #' . $targetUserId . ' actualizada a estado: ' . $nuevoEstado . '.';
            }
        }

        $pending = $pdo->query(
            "SELECT id, cedula, nombres, apellidos, email, telefono, tipo_vinculo, estado_cuenta, created_at
             FROM usuarios
             WHERE estado_cuenta = 'pendiente_aprobacion'
             ORDER BY created_at ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $roles = $pdo->query("SELECT id, nombre_rol FROM roles ORDER BY nivel_acceso DESC")->fetchAll(PDO::FETCH_ASSOC);

        return ['pending' => $pending, 'roles' => $roles, 'message' => $message];
    }
}