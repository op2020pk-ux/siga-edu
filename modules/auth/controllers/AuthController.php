<?php
// /opt/lampp/htdocs/siga-edu/modules/auth/controllers/AuthController.php
class AuthController
{
    public static function login(PDO $pdo): array
    {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'login') {
            $login = trim($_POST['login'] ?? '');
            $password = $_POST['password'] ?? '';
            if ($login === '' || $password === '') {
                $error = 'Ingresa tu cédula o correo y contraseña.';
            } else {
                $res = Auth::attempt($pdo, $login, $password);
                if ($res['ok']) {
                    header('Location: index.php?route=estudiantes');
                    exit;
                }
                $error = $res['message'];
            }
        }
        return ['error' => $error];
    }

    public static function register(PDO $pdo, array $authRules): array
    {
        $message = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'register') {
            $cedula = trim($_POST['cedula'] ?? '');
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $password = $_POST['password'] ?? '';
            $tipoVinculo = $_POST['tipo_vinculo'] ?? 'estudiante';

            if (!in_array($tipoVinculo, $authRules['allowed_registration_types'], true)) {
                $tipoVinculo = 'estudiante';
            }

            if ($cedula === '' || $nombres === '' || $apellidos === '' || $email === '' || strlen($password) < 6) {
                $error = 'Completa todos los campos obligatorios (contraseña mínima de 6 caracteres).';
            } else {
                $chk = $pdo->prepare("SELECT id FROM usuarios WHERE cedula = :ced OR email = :mail LIMIT 1");
                $chk->execute(['ced' => $cedula, 'mail' => $email]);
                if ($chk->fetch()) {
                    $error = 'Ya existe una cuenta registrada con esa cédula o correo electrónico.';
                } else {
                    $stmtCfg = $pdo->query("SELECT requiere_aprobacion_registro FROM configuracion_sistema WHERE id = 1");
                    $reqApproval = (int)($stmtCfg->fetchColumn() ?? 1) === 1;
                    $estado = $reqApproval ? 'pendiente_aprobacion' : 'activo';

                    $stmtRole = $pdo->prepare("SELECT id FROM roles WHERE LOWER(nombre_rol) LIKE :rol LIMIT 1");
                    $stmtRole->execute(['rol' => '%' . strtolower($tipoVinculo) . '%']);
                    $rolId = $stmtRole->fetchColumn() ?: 5;

                    $ins = $pdo->prepare(
                        "INSERT INTO usuarios (cedula, nombres, apellidos, email, password, telefono, tipo_vinculo, estado_cuenta, rol_id)
                         VALUES (:cedula, :nombres, :apellidos, :email, :password, :telefono, :tipo_vinculo, :estado_cuenta, :rol_id)"
                    );
                    $ins->execute([
                        'cedula' => $cedula,
                        'nombres' => $nombres,
                        'apellidos' => $apellidos,
                        'email' => $email,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'telefono' => $telefono,
                        'tipo_vinculo' => $tipoVinculo,
                        'estado_cuenta' => $estado,
                        'rol_id' => $rolId,
                    ]);

                    $message = $reqApproval
                        ? 'Solicitud enviada. Tu cuenta quedó PENDIENTE DE APROBACIÓN y será activada por el personal autorizado.'
                        : 'Cuenta creada y activada exitosamente. Ya puedes iniciar sesión.';
                }
            }
        }

        return ['message' => $message, 'error' => $error, 'allowed_types' => $authRules['allowed_registration_types']];
    }
}