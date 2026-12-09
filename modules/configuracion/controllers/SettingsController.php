<?php
// /opt/lampp/htdocs/siga-edu/modules/configuracion/controllers/SettingsController.php
class SettingsController
{
    private static function portadaConfigPath(): string
    {
        return __DIR__ . '/../../../config/portada_inicio.json';
    }

    public static function getPortadaConfig(): array
    {
        $path = self::portadaConfigPath();
        $default = ['enabled' => false, 'image_url' => ''];
        if (!file_exists($path)) {
            return $default;
        }
        $raw = @file_get_contents($path);
        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return $default;
        }
        return [
            'enabled' => !empty($decoded['enabled']) && !empty($decoded['image_url']),
            'image_url' => (string)($decoded['image_url'] ?? ''),
        ];
    }

    private static function savePortadaConfig(array $cfg): void
    {
        $path = self::portadaConfigPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($path, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private static function listarImagenesDesarrollador(): array
    {
        $dir = '/opt/lampp/htdocs/siga-edu/img_desarrollador';
        if (!is_dir($dir)) {
            return [];
        }
        $archivos = [];
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $dir . '/' . $item;
            if (!is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
                $archivos[] = $item;
            }
        }
        sort($archivos);
        return $archivos;
    }

    public static function index(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'configuracion.editar');
        $message = null;
        $error = null;
        $portada = self::getPortadaConfig();

        $baseDir = '/opt/lampp/htdocs/siga-edu';
        $dirImgSistema = $baseDir . '/img_sistema';
        $dirUploadsInst = $baseDir . '/public/uploads/institution';
        $dirDesarrollador = $baseDir . '/img_desarrollador';

        if (!is_dir($dirImgSistema)) {
            @mkdir($dirImgSistema, 0775, true);
        }
        if (!is_dir($dirUploadsInst)) {
            @mkdir($dirUploadsInst, 0775, true);
        }

        $imagenesDev = self::listarImagenesDesarrollador();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'save_settings') {
            $nombre = trim($_POST['nombre_institucion'] ?? '');
            $rif = trim($_POST['rif_codigo'] ?? '');
            $tel = trim($_POST['telefono'] ?? '');
            $dir = trim($_POST['direccion'] ?? '');
            $modo = in_array($_POST['modo_sistema'] ?? '', ['escuela', 'universidad'], true) ? $_POST['modo_sistema'] : 'escuela';
            $sector = in_array($_POST['sector'] ?? '', ['publico', 'privado'], true) ? $_POST['sector'] : 'privado';
            $reqApr = isset($_POST['requiere_aprobacion_registro']) ? 1 : 0;
            $notaReverso = trim($_POST['nota_reverso_carnet'] ?? '');
            $cargoAut = trim($_POST['cargo_autoridad'] ?? 'Dirección');

            $logoUrl = trim($_POST['logo_actual'] ?? 'img_sistema/logo-institucion.png');
            if ($logoUrl === '') {
                $logoUrl = 'img_sistema/logo-institucion.png';
            }

            // 1) Si se subió un archivo nuevo en el input `logo`
            if (!empty($_FILES['logo']['name'])) {
                if ((int)$_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'], true)) {
                        $fileName = 'logo_' . time() . '.' . $ext;
                        $dest1 = $dirImgSistema . '/' . $fileName;
                        $dest2 = $dirUploadsInst . '/' . $fileName;
                        if (move_uploaded_file($_FILES['logo']['tmp_name'], $dest1)) {
                            @chmod($dest1, 0644);
                            @copy($dest1, $dest2);
                            @chmod($dest2, 0644);
                            $logoUrl = 'img_sistema/' . $fileName;
                        } else {
                            $error = 'No se pudo mover el logo a img_sistema/. Revisa los permisos de carpeta en LAMPP.';
                        }
                    } else {
                        $error = 'Formato de logo no válido. Usa JPG, JPEG, PNG, WEBP o SVG.';
                    }
                } elseif ((int)$_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $error = 'Error al subir el logo (código ' . (int)$_FILES['logo']['error'] . ').';
                }
            } elseif (!empty($_POST['logo_desde_dev'])) {
                // 2) Si el usuario eligió una imagen de `img_desarrollador/`
                $elegida = basename((string)$_POST['logo_desde_dev']);
                $origenDev = $dirDesarrollador . '/' . $elegida;
                if (is_file($origenDev)) {
                    $ext = strtolower(pathinfo($elegida, PATHINFO_EXTENSION));
                    $fileName = 'logo_' . time() . '.' . $ext;
                    $dest1 = $dirImgSistema . '/' . $fileName;
                    $dest2 = $dirUploadsInst . '/' . $fileName;
                    if (@copy($origenDev, $dest1)) {
                        @chmod($dest1, 0644);
                        @copy($dest1, $dest2);
                        @chmod($dest2, 0644);
                        $logoUrl = 'img_sistema/' . $fileName;
                    }
                }
            }

            // 3) Imagen de inicio a pantalla completa
            $portadaImg = $portada['image_url'];
            $portadaActiva = isset($_POST['portada_activa']) ? true : false;

            if (isset($_POST['quitar_portada'])) {
                $portadaImg = '';
                $portadaActiva = false;
            } elseif (!empty($_FILES['imagen_inicio']['name'])) {
                if ((int)$_FILES['imagen_inicio']['error'] === UPLOAD_ERR_OK) {
                    $extInicio = strtolower(pathinfo($_FILES['imagen_inicio']['name'], PATHINFO_EXTENSION));
                    if (in_array($extInicio, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $inicioName = 'inicio_fullscreen_' . time() . '.' . $extInicio;
                        $destInicio1 = $dirImgSistema . '/' . $inicioName;
                        $destInicio2 = $dirUploadsInst . '/' . $inicioName;
                        if (move_uploaded_file($_FILES['imagen_inicio']['tmp_name'], $destInicio1)) {
                            @chmod($destInicio1, 0644);
                            @copy($destInicio1, $destInicio2);
                            @chmod($destInicio2, 0644);
                            $portadaImg = 'img_sistema/' . $inicioName;
                            $portadaActiva = true;
                        } else {
                            $error = 'No se pudo mover la imagen de inicio a img_sistema/.';
                        }
                    } else {
                        $error = 'Formato de imagen de inicio no válido. Usa JPG, JPEG, PNG o WEBP.';
                    }
                } elseif ((int)$_FILES['imagen_inicio']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $error = 'Error al subir la imagen de inicio (código ' . (int)$_FILES['imagen_inicio']['error'] . ').';
                }
            }

            self::savePortadaConfig([
                'enabled' => $portadaActiva && !empty($portadaImg),
                'image_url' => $portadaImg,
            ]);
            $portada = self::getPortadaConfig();

            $stmt = $pdo->prepare(
                "UPDATE configuracion_sistema
                 SET nombre_institucion=:nom, rif_codigo=:rif, telefono=:tel, direccion=:dir,
                     logo_url=:logo, modo_sistema=:modo, sector=:sec,
                     requiere_aprobacion_registro=:req, nota_reverso_carnet=:nota, cargo_autoridad=:cargo
                 WHERE id = 1"
            );
            $stmt->execute([
                'nom' => $nombre,
                'rif' => $rif,
                'tel' => $tel,
                'dir' => $dir,
                'logo' => $logoUrl,
                'modo' => $modo,
                'sec' => $sector,
                'req' => $reqApr,
                'nota' => $notaReverso,
                'cargo' => $cargoAut,
            ]);
            $message = $error ? null : 'Configuración general del sistema e imagen de inicio guardadas.';
        }

        $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        return [
            'config' => $config,
            'portada' => $portada,
            'imagenes_dev' => $imagenesDev,
            'message' => $message,
            'error' => $error,
        ];
    }
}