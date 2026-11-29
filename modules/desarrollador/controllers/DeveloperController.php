<?php
// /opt/lampp/htdocs/siga-edu/modules/desarrollador/controllers/DeveloperController.php
class DeveloperController
{
    private const DEV_EDIT_PIN = '20175020';

    private static function perfilPath(): string
    {
        return __DIR__ . '/../../../config/desarrollador_perfil.json';
    }

    public static function getPerfilConfig(): array
    {
        $path = self::perfilPath();
        $default = [
            'foto_url' => 'img_sistema/desarrollador.png',
            'nombre_mostrado' => 'Omar Antonio Pinto Monzón',
            'rol_titulo' => 'Desarrollador de Sistemas · T.S.U. en Informática (en curso de grado) y Educación',
            'ubicacion' => 'La Victoria, Estado Aragua, Venezuela',
            'correo' => 'op2020pk@gmail.com',
            'github' => 'https://github.com/op2020pk-ux',
            'whatsapp_o_tel' => '',
            'biografia' => 'Desarrollador apasionado por crear aplicaciones de escritorio en Python (Tkinter, SQLite3) y sistemas web modulares en PHP, MySQL y Linux. Enfocado en soluciones prácticas, educativas y comunitarias con diseño limpio y funcional.',
            'especialidades' => 'PHP 8+, MySQL / MariaDB, Python (Tkinter, SQLite3), HTML5 / CSS3, Linux Mint / Ubuntu, Git y GitHub',
        ];

        if (!file_exists($path)) {
            return $default;
        }

        $raw = @file_get_contents($path);
        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return $default;
        }

        return array_merge($default, $decoded);
    }

    private static function savePerfilConfig(array $cfg): void
    {
        @file_put_contents(self::perfilPath(), json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public static function info(PDO $pdo, ?array $currentUser): array
    {
        if ($currentUser) {
            Rbac::requirePermission($pdo, $currentUser, 'desarrollador.ver');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $message = null;
        $error = null;
        $perfil = self::getPerfilConfig();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['form_action'] ?? '';

            if ($action === 'unlock_dev_edit') {
                $pin = trim((string)($_POST['dev_pin'] ?? ''));
                if ($pin === self::DEV_EDIT_PIN) {
                    $_SESSION['dev_edit_unlocked'] = true;
                    $message = 'Acceso concedido. Ya puedes editar tu información de desarrollador.';
                } else {
                    $_SESSION['dev_edit_unlocked'] = false;
                    $error = 'Clave incorrecta. Solo el desarrollador autorizado puede modificar estos datos.';
                }
            } elseif ($action === 'lock_dev_edit') {
                $_SESSION['dev_edit_unlocked'] = false;
                $message = 'Panel de edición bloqueado nuevamente.';
            } elseif ($action === 'save_dev_profile') {
                if (empty($_SESSION['dev_edit_unlocked'])) {
                    $error = 'Debes ingresar la clave de acceso antes de guardar cambios.';
                } else {
                    $nombreMostrado = trim($_POST['nombre_mostrado'] ?? $perfil['nombre_mostrado']);
                    $rolTitulo = trim($_POST['rol_titulo'] ?? $perfil['rol_titulo']);
                    $ubicacion = trim($_POST['ubicacion'] ?? $perfil['ubicacion']);
                    $correo = trim($_POST['correo'] ?? $perfil['correo']);
                    $github = trim($_POST['github'] ?? $perfil['github']);
                    $tel = trim($_POST['whatsapp_o_tel'] ?? '');
                    $biografia = trim($_POST['biografia'] ?? $perfil['biografia']);
                    $especialidades = trim($_POST['especialidades'] ?? $perfil['especialidades']);

                    $fotoUrl = $perfil['foto_url'];
                    if (!empty($_FILES['foto_desarrollador']['name']) && $_FILES['foto_desarrollador']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['foto_desarrollador']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                            $fileName = 'dev_omar_' . time() . '.' . $ext;
                            $dest1 = '/opt/lampp/htdocs/siga-edu/img_sistema/' . $fileName;
                            $dest2 = '/opt/lampp/htdocs/siga-edu/public/uploads/institution/' . $fileName;
                            if (move_uploaded_file($_FILES['foto_desarrollador']['tmp_name'], $dest1)) {
                                @copy($dest1, $dest2);
                                $fotoUrl = 'img_sistema/' . $fileName;
                            }
                        }
                    }

                    $nuevoPerfil = [
                        'foto_url' => $fotoUrl,
                        'nombre_mostrado' => $nombreMostrado !== '' ? $nombreMostrado : $perfil['nombre_mostrado'],
                        'rol_titulo' => $rolTitulo !== '' ? $rolTitulo : $perfil['rol_titulo'],
                        'ubicacion' => $ubicacion !== '' ? $ubicacion : $perfil['ubicacion'],
                        'correo' => $correo !== '' ? $correo : $perfil['correo'],
                        'github' => $github,
                        'whatsapp_o_tel' => $tel,
                        'biografia' => $biografia,
                        'especialidades' => $especialidades,
                    ];

                    self::savePerfilConfig($nuevoPerfil);
                    $perfil = self::getPerfilConfig();
                    $message = 'Perfil, imagen y datos de contacto del desarrollador actualizados.';
                }
            }
        }

        return [
            'developer' => [
                'sistema' => 'SIGA-EDU',
                'version' => '1.0.0',
                'autor' => $perfil['nombre_mostrado'],
                'rol_titulo' => $perfil['rol_titulo'],
                'ubicacion' => $perfil['ubicacion'],
                'correo' => $perfil['correo'],
                'github' => $perfil['github'],
                'whatsapp_o_tel' => $perfil['whatsapp_o_tel'],
                'biografia' => $perfil['biografia'],
                'especialidades' => $perfil['especialidades'],
                'foto_url' => $perfil['foto_url'],
                'stack' => 'PHP 8+, MySQL / MariaDB, HTML5, CSS3, JavaScript, Python / Linux',
                'arquitectura' => 'Modular por dominios con RBAC y generación de reportes / carnets',
            ],
            'can_edit' => !empty($_SESSION['dev_edit_unlocked']),
            'message' => $message,
            'error' => $error,
        ];
    }
}