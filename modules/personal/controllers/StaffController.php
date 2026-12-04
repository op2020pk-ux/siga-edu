<?php
// /opt/lampp/htdocs/siga-edu/modules/personal/controllers/StaffController.php
class StaffController
{
    public static function index(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'personal.ver');
        $rows = $pdo->query(
            "SELECT fp.*, u.cedula, u.nombres, u.apellidos, u.telefono, u.foto_url, r.nombre_rol
             FROM fichas_personal fp
             INNER JOIN usuarios u ON u.id = fp.usuario_id
             LEFT JOIN roles r ON r.id = u.rol_id
             ORDER BY fp.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        return ['staff' => $rows];
    }

    public static function create(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'personal.crear');
        $message = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'save_staff') {
            $cedula = trim($_POST['cedula'] ?? '');
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $tipoPersonal = $_POST['tipo_personal'] ?? 'docente';
            $codigoEmpleado = trim($_POST['codigo_empleado'] ?? '');
            $cargo = trim($_POST['cargo'] ?? '');
            $departamento = trim($_POST['departamento_area'] ?? '');
            $fechaIngreso = $_POST['fecha_ingreso'] ?: date('Y-m-d');
            $fechaFin = !empty($_POST['fecha_fin_servicio']) ? $_POST['fecha_fin_servicio'] : null;
            $observaciones = trim($_POST['observaciones'] ?? '');
            $rolId = (int)($_POST['rol_id'] ?? 3);

            $fotoUrl = 'public/uploads/users_photos/default-user.png';
            if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $fileName = 'staff_' . preg_replace('/[^a-zA-Z0-9]/', '_', $cedula) . '_' . time() . '.' . $ext;
                    $dest = '/opt/lampp/htdocs/siga-edu/public/uploads/users_photos/' . $fileName;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $dest)) {
                        $fotoUrl = 'public/uploads/users_photos/' . $fileName;
                        copy($dest, '/opt/lampp/htdocs/siga-edu/img_usuarios/' . $fileName);
                    }
                }
            }

            if ($cedula === '' || $nombres === '' || $apellidos === '' || $codigoEmpleado === '') {
                $error = 'Cédula, nombres, apellidos y código de empleado son obligatorios.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmtU = $pdo->prepare("SELECT id FROM usuarios WHERE cedula = :ced LIMIT 1");
                    $stmtU->execute(['ced' => $cedula]);
                    $usuarioId = (int)($stmtU->fetchColumn() ?: 0);

                    if ($usuarioId === 0) {
                        $insU = $pdo->prepare(
                            "INSERT INTO usuarios (cedula, nombres, apellidos, email, password, telefono, foto_url, tipo_vinculo, estado_cuenta, rol_id)
                             VALUES (:ced, :nom, :ape, :mail, :pwd, :tel, :foto, :tv, 'activo', :rol)"
                        );
                        $insU->execute([
                            'ced' => $cedula,
                            'nom' => $nombres,
                            'ape' => $apellidos,
                            'mail' => $email !== '' ? $email : strtolower($codigoEmpleado) . '@siga-edu.local',
                            'pwd' => password_hash('Siga2026*', PASSWORD_DEFAULT),
                            'tel' => $telefono,
                            'foto' => $fotoUrl,
                            'tv' => $tipoPersonal,
                            'rol' => $rolId,
                        ]);
                        $usuarioId = (int)$pdo->lastInsertId();
                    } else {
                        $pdo->prepare("UPDATE usuarios SET nombres=:nom, apellidos=:ape, telefono=:tel, foto_url=:foto, tipo_vinculo=:tv, rol_id=:rol, estado_cuenta='activo' WHERE id=:id")
                            ->execute(['nom' => $nombres, 'ape' => $apellidos, 'tel' => $telefono, 'foto' => $fotoUrl, 'tv' => $tipoPersonal, 'rol' => $rolId, 'id' => $usuarioId]);
                    }

                    $insF = $pdo->prepare(
                        "INSERT INTO fichas_personal (usuario_id, codigo_empleado, cargo, departamento_area, tipo_personal, fecha_ingreso, fecha_fin_servicio, observaciones, activo)
                         VALUES (:uid, :cod, :cargo, :dep, :tp, :fi, :ff, :obs, 1)"
                    );
                    $insF->execute([
                        'uid' => $usuarioId,
                        'cod' => $codigoEmpleado,
                        'cargo' => $cargo !== '' ? $cargo : ucfirst($tipoPersonal),
                        'dep' => $departamento !== '' ? $departamento : 'General',
                        'tp' => $tipoPersonal,
                        'fi' => $fechaIngreso,
                        'ff' => $fechaFin,
                        'obs' => $observaciones,
                    ]);
                    $fichaId = (int)$pdo->lastInsertId();

                    $pdo->prepare("INSERT INTO asignacion_rol_personal (ficha_personal_id, rol_id, sede_nombre, fecha_asignacion) VALUES (:fid, :rid, 'Sede Principal', :fa)")
                        ->execute(['fid' => $fichaId, 'rid' => $rolId, 'fa' => $fechaIngreso]);

                    $pdo->commit();
                    $message = 'Ficha de personal registrada correctamente.';
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'Error al registrar personal: ' . $e->getMessage();
                }
            }
        }

        $roles = $pdo->query("SELECT id, nombre_rol FROM roles ORDER BY nivel_acceso DESC")->fetchAll(PDO::FETCH_ASSOC);
        return ['roles' => $roles, 'message' => $message, 'error' => $error];
    }

    public static function profile(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'personal.ver');
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare(
            "SELECT fp.*, u.cedula, u.nombres, u.apellidos, u.email, u.telefono, u.foto_url, r.nombre_rol
             FROM fichas_personal fp
             INNER JOIN usuarios u ON u.id = fp.usuario_id
             LEFT JOIN roles r ON r.id = u.rol_id
             WHERE fp.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return ['person' => $stmt->fetch(PDO::FETCH_ASSOC)];
    }
}