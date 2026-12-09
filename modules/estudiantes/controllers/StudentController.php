<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/controllers/StudentController.php
class StudentController
{
    private static function projectRoot(): string
    {
        $root = realpath(__DIR__ . '/../../..');
        return $root !== false ? $root : '/opt/lampp/htdocs/siga-edu';
    }

    public static function resolvePhotoDataUri(?string $rawPath): ?string
    {
        $rawPath = trim((string)$rawPath);
        if ($rawPath === '') {
            return null;
        }

        if (preg_match('#^(https?://|data:image/)#i', $rawPath)) {
            return $rawPath;
        }

        $root = self::projectRoot();
        $clean = ltrim(str_replace(['..\\', '../', '\\'], ['/', '/', '/'], $rawPath), '/');
        $baseName = basename($clean);

        $candidates = [
            $root . '/public/' . $clean,
            $root . '/public/uploads/' . $clean,
            $root . '/public/uploads/institution/' . $baseName,
            $root . '/public/uploads/students/' . $baseName,
            $root . '/' . $clean,
            $root . '/img_sistema/' . $baseName,
        ];

        foreach ($candidates as $fsPath) {
            if (is_file($fsPath) && is_readable($fsPath)) {
                $bytes = @file_get_contents($fsPath);
                if ($bytes !== false && $bytes !== '') {
                    $mime = function_exists('mime_content_type') ? (string)@mime_content_type($fsPath) : '';
                    $ext = strtolower(pathinfo($fsPath, PATHINFO_EXTENSION));
                    $fallbackMime = match ($ext) {
                        'png' => 'image/png',
                        'webp' => 'image/webp',
                        'gif' => 'image/gif',
                        default => 'image/jpeg',
                    };
                    $realMime = strpos($mime, 'image/') === 0 ? $mime : $fallbackMime;
                    return 'data:' . $realMime . ';base64,' . base64_encode($bytes);
                }
            }
        }

        return null;
    }

    public static function generateNextExpediente(PDO $pdo): string
    {
        $year = date('Y');
        $prefix = 'EXP-' . $year . '-';
        $maxNum = 0;

        $stmt = $pdo->prepare("SELECT codigo_expediente FROM estudiantes WHERE codigo_expediente LIKE :prefix");
        $stmt->execute(['prefix' => $prefix . '%']);
        $codes = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($codes as $code) {
            if (preg_match('/^EXP-' . preg_quote($year, '/') . '-(\d+)$/', trim((string)$code), $m)) {
                $num = (int)$m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return $prefix . str_pad((string)($maxNum + 1), 4, '0', STR_PAD_LEFT);
    }

    private static function getTableColumns(PDO $pdo, string $table): array
    {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function findPhotoColumn(array $cols): ?string
    {
        foreach (['foto_url', 'foto', 'imagen', 'imagen_url', 'avatar'] as $col) {
            if (in_array($col, $cols, true)) {
                return $col;
            }
        }
        return null;
    }

    private static function saveUploadedStudentPhoto(array $file): ?string
    {
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $root = self::projectRoot();
        $fileName = 'est_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest1 = $root . '/img_sistema/' . $fileName;
        $dest2 = $root . '/public/uploads/institution/' . $fileName;

        if (!is_dir(dirname($dest1))) {
            @mkdir(dirname($dest1), 0775, true);
        }
        if (!is_dir(dirname($dest2))) {
            @mkdir(dirname($dest2), 0775, true);
        }

        if (move_uploaded_file((string)$file['tmp_name'], $dest1)) {
            @copy($dest1, $dest2);
            return 'img_sistema/' . $fileName;
        }

        return null;
    }

    private static function writeStudentPdfFile(array $student, array $config, int $id): string
    {
        $cedDigits = preg_replace('/\D+/', '', (string)($student['cedula'] ?? ''));
        $fileName = 'SIGA-EDU-' . ($cedDigits !== '' ? $cedDigits : 'estudiante_' . $id) . '.pdf';

        $root = self::projectRoot();
        $folder = $root . '/DATOS ESTUDIANTILES PDF';
        if (!is_dir($folder)) {
            @mkdir($folder, 0775, true);
        }
        $fullPdfPath = $folder . '/' . $fileName;

        $lineas = [
            ($config['nombre_institucion'] ?? 'SIGA-EDU') . ' - FICHA ESTUDIANTIL',
            'Codigo Unico: ' . ($student['codigo_unico_calc'] ?? '') . ' | Cedula: ' . ($student['cedula_fmt'] ?? ($student['cedula'] ?? '')),
            'Nombre y Apellido: ' . ($student['nombres'] ?? '') . ' ' . ($student['apellidos'] ?? ''),
            'Fecha Nac.: ' . ($student['fecha_nac_fmt'] ?? '—') . ' | Edad: ' . ($student['edad_fmt'] ?? '—') . ' | Genero: ' . ($student['genero_fmt'] ?? '—'),
            'Fecha Ingreso: ' . ($student['fecha_ingreso_fmt'] ?? '—') . ' | Ano Academico: ' . ($student['anio_acad_fmt'] ?? '—'),
            'Representante: ' . ($student['representante_nombre'] ?? '—') . ' | Telefono: ' . ($student['telefono_fmt'] ?? '—'),
            'Direccion: ' . ($student['direccion_fmt'] ?? '—'),
            'Observacion: ' . ($student['observacion_fmt'] ?? '—'),
        ];

        $stream = "BT /F1 11 Tf 40 750 Td 16 TL ";
        foreach ($lineas as $l) {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $l);
            $safe = $ascii !== false ? $ascii : $l;
            $cleanTxt = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $safe);
            $stream .= "({$cleanTxt}) Tj T* ";
        }
        $stream .= "ET";

        $pdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n"
             . "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n"
             . "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>endobj\n"
             . "4 0 obj<< /Length " . strlen($stream) . " >>stream\n{$stream}\nendstream endobj\n"
             . "5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\n";
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n"
              . str_pad((string)($xrefPos - 68), 10, '0', STR_PAD_LEFT) . " 00000 n \n"
              . "trailer<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        @file_put_contents($fullPdfPath, $pdf);

        return '/opt/lampp/htdocs/siga-edu/DATOS ESTUDIANTILES PDF/' . $fileName;
    }

    public static function index(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'estudiantes.ver');

        $message = null;
        $error = null;
        $search = trim($_GET['q'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'create_student') {
            Rbac::requirePermission($pdo, $currentUser, 'estudiantes.crear');

            $cedula = trim($_POST['cedula'] ?? '');
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $expediente = trim($_POST['codigo_expediente'] ?? '');
            $nivel = trim($_POST['nivel_o_carrera'] ?? '');
            $seccion = trim($_POST['seccion_o_cohorte'] ?? '');
            $representante = trim($_POST['representante_nombre'] ?? '');
            $telefonoRep = trim($_POST['representante_telefono'] ?? '');

            if ($expediente === '') {
                $expediente = self::generateNextExpediente($pdo);
            } else {
                $checkExp = $pdo->prepare("SELECT id FROM estudiantes WHERE codigo_expediente = :exp LIMIT 1");
                $checkExp->execute(['exp' => $expediente]);
                if ($checkExp->fetch()) {
                    $expediente = self::generateNextExpediente($pdo);
                }
            }

            $fotoUrl = !empty($_FILES['foto']) ? self::saveUploadedStudentPhoto($_FILES['foto']) : null;

            if ($cedula === '' || $nombres === '' || $apellidos === '' || $nivel === '') {
                $error = 'Completa los campos obligatorios: cédula, nombres, apellidos y grado/año/carrera.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmtUser = $pdo->prepare("SELECT id FROM usuarios WHERE cedula = :cedula LIMIT 1");
                    $stmtUser->execute(['cedula' => $cedula]);
                    $usuarioId = (int)($stmtUser->fetchColumn() ?: 0);

                    $userCols = self::getTableColumns($pdo, 'usuarios');
                    $userPhotoCol = self::findPhotoColumn($userCols);

                    if ($usuarioId === 0) {
                        $rolEstId = (int)($pdo->query("SELECT id FROM roles WHERE nombre_rol = 'Estudiante' LIMIT 1")->fetchColumn() ?: 4);
                        $emailTmp = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cedula)) . '@siga-edu.local';
                        $passHash = password_hash($cedula, PASSWORD_DEFAULT);

                        $fields = [];
                        $params = [];

                        $candidateMap = [
                            'cedula' => $cedula,
                            'nombres' => $nombres,
                            'apellidos' => $apellidos,
                            'correo' => $emailTmp,
                            'email' => $emailTmp,
                            'password' => $passHash,
                            'clave_hash' => $passHash,
                            'password_hash' => $passHash,
                            'clave' => $passHash,
                            'rol_id' => $rolEstId,
                            'estado' => 'activo',
                        ];
                        if ($userPhotoCol && $fotoUrl !== null) {
                            $candidateMap[$userPhotoCol] = $fotoUrl;
                        }

                        foreach ($candidateMap as $col => $val) {
                            if (in_array($col, $userCols, true)) {
                                $fields[$col] = ':' . $col;
                                $params[$col] = $val;
                            }
                        }

                        $sqlInsUser = sprintf(
                            "INSERT INTO usuarios (%s) VALUES (%s)",
                            implode(', ', array_keys($fields)),
                            implode(', ', array_values($fields))
                        );
                        $insUser = $pdo->prepare($sqlInsUser);
                        $insUser->execute($params);
                        $usuarioId = (int)$pdo->lastInsertId();
                    } elseif ($userPhotoCol && $fotoUrl !== null) {
                        $updUPhoto = $pdo->prepare("UPDATE usuarios SET `{$userPhotoCol}` = :foto WHERE id = :uid");
                        $updUPhoto->execute(['foto' => $fotoUrl, 'uid' => $usuarioId]);
                    }

                    $estCols = self::getTableColumns($pdo, 'estudiantes');
                    $estPhotoCol = self::findPhotoColumn($estCols);
                    $estFields = [];
                    $estParams = [];

                    $estMap = [
                        'usuario_id' => $usuarioId,
                        'codigo_expediente' => $expediente,
                        'nivel_o_carrera' => $nivel,
                        'seccion_o_cohorte' => $seccion,
                        'representante_nombre' => $representante,
                        'representante_telefono' => $telefonoRep,
                        'estado_academico' => 'activo',
                    ];
                    if ($estPhotoCol) {
                        $estMap[$estPhotoCol] = $fotoUrl;
                    }

                    foreach ($estMap as $col => $val) {
                        if (in_array($col, $estCols, true)) {
                            $estFields[$col] = ':' . $col;
                            $estParams[$col] = $val;
                        }
                    }

                    $sqlInsEst = sprintf(
                        "INSERT INTO estudiantes (%s) VALUES (%s)",
                        implode(', ', array_keys($estFields)),
                        implode(', ', array_values($estFields))
                    );
                    $insEst = $pdo->prepare($sqlInsEst);
                    $insEst->execute($estParams);

                    $pdo->commit();
                    $message = "Estudiante registrado con el código de expediente automático: {$expediente}.";
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'Error al registrar el estudiante: ' . $e->getMessage();
                }
            }
        }

        $sql = "SELECT e.*, u.cedula, u.nombres, u.apellidos, r.nombre_rol
                FROM estudiantes e
                INNER JOIN usuarios u ON u.id = e.usuario_id
                LEFT JOIN roles r ON r.id = u.rol_id";
        $params = [];

        if ($search !== '') {
            $sql .= " WHERE u.cedula LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q OR e.codigo_expediente LIKE :q";
            $params['q'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY e.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'students' => $students,
            'next_expediente' => self::generateNextExpediente($pdo),
            'search' => $search,
            'message' => $message,
            'error' => $error,
        ];
    }

    public static function record(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'estudiantes.ver');
        $id = (int)($_GET['id'] ?? 1);
        $message = null;
        $error = null;

        $estCols = self::getTableColumns($pdo, 'estudiantes');
        $userCols = self::getTableColumns($pdo, 'usuarios');
        $estPhotoCol = self::findPhotoColumn($estCols);
        $userPhotoCol = self::findPhotoColumn($userCols);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'update_student') {
            $cedula = trim($_POST['cedula'] ?? '');
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $nivel = trim($_POST['nivel_o_carrera'] ?? '');
            $seccion = trim($_POST['seccion_o_cohorte'] ?? '');
            $representante = trim($_POST['representante_nombre'] ?? '');
            $telefonoRep = trim($_POST['representante_telefono'] ?? '');
            $estadoAcad = trim($_POST['estado_academico'] ?? 'activo');
            $condMed = trim($_POST['condiciones_medicas'] ?? '');

            if ($cedula === '' || $nombres === '' || $apellidos === '' || $nivel === '') {
                $error = 'Cédula, nombres, apellidos y grado/año/carrera son obligatorios.';
            } else {
                $pdo->beginTransaction();
                try {
                    $selCols = ['usuario_id'];
                    if ($estPhotoCol) {
                        $selCols[] = "`{$estPhotoCol}`";
                    }
                    $stmtCur = $pdo->prepare("SELECT " . implode(', ', $selCols) . " FROM estudiantes WHERE id = :id LIMIT 1");
                    $stmtCur->execute(['id' => $id]);
                    $curEst = $stmtCur->fetch(PDO::FETCH_ASSOC);

                    if ($curEst) {
                        $uid = (int)$curEst['usuario_id'];
                        $nuevaFoto = !empty($_FILES['foto']) ? self::saveUploadedStudentPhoto($_FILES['foto']) : null;
                        $fotoActual = $estPhotoCol ? ($curEst[$estPhotoCol] ?? null) : null;
                        $fotoFinal = $nuevaFoto ?: $fotoActual;

                        $uSet = ['cedula = :ced', 'nombres = :nom', 'apellidos = :ape'];
                        $uParams = [
                            'ced' => $cedula,
                            'nom' => $nombres,
                            'ape' => $apellidos,
                            'uid' => $uid,
                        ];
                        if ($userPhotoCol && $fotoFinal !== null) {
                            $uSet[] = "`{$userPhotoCol}` = :ufoto";
                            $uParams['ufoto'] = $fotoFinal;
                        }
                        $updUser = $pdo->prepare("UPDATE usuarios SET " . implode(', ', $uSet) . " WHERE id = :uid");
                        $updUser->execute($uParams);

                        $setParts = [];
                        $updParams = ['id' => $id];

                        $fieldMap = [
                            'nivel_o_carrera' => $nivel,
                            'seccion_o_cohorte' => $seccion,
                            'representante_nombre' => $representante,
                            'representante_telefono' => $telefonoRep,
                            'estado_academico' => $estadoAcad !== '' ? $estadoAcad : 'activo',
                            'condiciones_medicas' => $condMed,
                        ];
                        if ($estPhotoCol) {
                            $fieldMap[$estPhotoCol] = $fotoFinal;
                        }

                        foreach ($fieldMap as $col => $val) {
                            if (in_array($col, $estCols, true)) {
                                $setParts[] = "`{$col}` = :{$col}";
                                $updParams[$col] = $val;
                            }
                        }

                        if (!empty($setParts)) {
                            $sqlUpdEst = "UPDATE estudiantes SET " . implode(', ', $setParts) . " WHERE id = :id";
                            $updEst = $pdo->prepare($sqlUpdEst);
                            $updEst->execute($updParams);
                        }

                        $pdo->commit();
                        $message = 'Datos y foto del estudiante actualizados correctamente.';
                    } else {
                        $pdo->rollBack();
                        $error = 'No se encontró el expediente del estudiante.';
                    }
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'Error al actualizar el estudiante: ' . $e->getMessage();
                }
            }
        }

        $photoSelect = 'NULL AS foto_guardada';
        if ($estPhotoCol && $userPhotoCol) {
            $photoSelect = "COALESCE(NULLIF(e.`{$estPhotoCol}`, ''), NULLIF(u.`{$userPhotoCol}`, '')) AS foto_guardada";
        } elseif ($estPhotoCol) {
            $photoSelect = "e.`{$estPhotoCol}` AS foto_guardada";
        } elseif ($userPhotoCol) {
            $photoSelect = "u.`{$userPhotoCol}` AS foto_guardada";
        }

        $stmt = $pdo->prepare(
            "SELECT e.*, u.cedula, u.nombres, u.apellidos, {$photoSelect}
             FROM estudiantes e
             INNER JOIN usuarios u ON u.id = e.usuario_id
             WHERE e.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($student) {
            $student['foto_data_uri'] = self::resolvePhotoDataUri($student['foto_guardada'] ?? null);
        }

        return [
            'student' => $student,
            'edit_mode' => (($_GET['edit'] ?? '') === '1') || ($error !== null),
            'message' => $message,
            'error' => $error,
        ];
    }

    public static function buildUniqueStudentCode(string $cedulaRaw, string $nombresRaw, string $apellidosRaw): string
    {
        $digits = preg_replace('/\D/', '', $cedulaRaw);
        $prim2 = str_pad(substr($digits, 0, 2), 2, '0', STR_PAD_LEFT);
        $ult2 = strlen($digits) >= 2 ? substr($digits, -2) : str_pad($digits, 2, '0', STR_PAD_LEFT);

        $iniciales = '';
        $palabras = preg_split('/\s+/', trim($nombresRaw . ' ' . $apellidosRaw)) ?: [];
        foreach ($palabras as $p) {
            if ($p !== '') {
                $iniciales .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
            }
        }

        return $prim2 . $iniciales . $ult2;
    }

    public static function listatado(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'estudiantes.ver');

        $message = null;
        $error = null;

        $estCols = self::getTableColumns($pdo, 'estudiantes');
        $userCols = self::getTableColumns($pdo, 'usuarios');
        $estPhotoCol = self::findPhotoColumn($estCols);
        $userPhotoCol = self::findPhotoColumn($userCols);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'quick_update_listatado') {
            $sid = (int)($_POST['student_id'] ?? 0);
            $cedula = trim($_POST['cedula'] ?? '');
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $fechaNac = trim($_POST['fecha_nacimiento'] ?? '');
            $genero = trim($_POST['genero'] ?? '');
            $fechaIngreso = trim($_POST['fecha_ingreso'] ?? '');
            $anioEscolar = trim($_POST['anio_escolar'] ?? '');
            $mencion = trim($_POST['mencion'] ?? '');
            $nivel = trim($_POST['nivel_o_carrera'] ?? '');
            $representante = trim($_POST['representante_nombre'] ?? '');
            $telefono = trim($_POST['representante_telefono'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            $observacion = trim($_POST['observacion'] ?? '');

            if ($sid <= 0 || $cedula === '' || $nombres === '' || $apellidos === '') {
                $error = 'Cédula, nombres y apellidos son obligatorios.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmtCur = $pdo->prepare("SELECT usuario_id FROM estudiantes WHERE id = :id LIMIT 1");
                    $stmtCur->execute(['id' => $sid]);
                    $uid = (int)($stmtCur->fetchColumn() ?: 0);

                    if ($uid > 0) {
                        $nuevaFoto = !empty($_FILES['foto']) ? self::saveUploadedStudentPhoto($_FILES['foto']) : null;

                        $uSet = ['cedula = :ced', 'nombres = :nom', 'apellidos = :ape'];
                        $uParams = ['ced' => $cedula, 'nom' => $nombres, 'ape' => $apellidos, 'uid' => $uid];

                        if (in_array('fecha_nacimiento', $userCols, true)) {
                            $uSet[] = 'fecha_nacimiento = :fnac';
                            $uParams['fnac'] = $fechaNac !== '' ? $fechaNac : null;
                        }
                        if (in_array('genero', $userCols, true)) {
                            $uSet[] = 'genero = :gen';
                            $uParams['gen'] = $genero !== '' ? $genero : null;
                        }
                        if (in_array('direccion', $userCols, true)) {
                            $uSet[] = 'direccion = :dir';
                            $uParams['dir'] = $direccion !== '' ? $direccion : null;
                        }
                        if ($userPhotoCol && $nuevaFoto !== null) {
                            $uSet[] = "`{$userPhotoCol}` = :ufoto";
                            $uParams['ufoto'] = $nuevaFoto;
                        }

                        $pdo->prepare("UPDATE usuarios SET " . implode(', ', $uSet) . " WHERE id = :uid")->execute($uParams);

                        $eSet = [];
                        $eParams = ['id' => $sid];
                        $eMap = [
                            'fecha_nacimiento' => $fechaNac !== '' ? $fechaNac : null,
                            'genero' => $genero !== '' ? $genero : null,
                            'sexo' => $genero !== '' ? $genero : null,
                            'fecha_ingreso' => $fechaIngreso !== '' ? $fechaIngreso : null,
                            'anio_escolar' => $anioEscolar !== '' ? $anioEscolar : null,
                            'ano_escolar' => $anioEscolar !== '' ? $anioEscolar : null,
                            'mencion' => $mencion !== '' ? $mencion : null,
                            'nivel_o_carrera' => $nivel !== '' ? $nivel : null,
                            'representante_nombre' => $representante !== '' ? $representante : null,
                            'representante_telefono' => $telefono !== '' ? $telefono : null,
                            'telefono' => $telefono !== '' ? $telefono : null,
                            'direccion' => $direccion !== '' ? $direccion : null,
                            'observacion' => $observacion !== '' ? $observacion : null,
                            'observaciones' => $observacion !== '' ? $observacion : null,
                            'condiciones_medicas' => $observacion !== '' ? $observacion : null,
                        ];
                        if ($estPhotoCol && $nuevaFoto !== null) {
                            $eMap[$estPhotoCol] = $nuevaFoto;
                        }

                        foreach ($eMap as $col => $val) {
                            if (in_array($col, $estCols, true)) {
                                $eSet[] = "`{$col}` = :{$col}";
                                $eParams[$col] = $val;
                            }
                        }

                        if (!empty($eSet)) {
                            $pdo->prepare("UPDATE estudiantes SET " . implode(', ', $eSet) . " WHERE id = :id")->execute($eParams);
                        }

                        $pdo->commit();
                        $message = 'Datos del estudiante actualizados correctamente.';
                    } else {
                        $pdo->rollBack();
                        $error = 'Estudiante no encontrado.';
                    }
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'Error al actualizar: ' . $e->getMessage();
                }
            }
        }

        $photoSelect = 'NULL AS foto_guardada';
        if ($estPhotoCol && $userPhotoCol) {
            $photoSelect = "COALESCE(NULLIF(e.`{$estPhotoCol}`, ''), NULLIF(u.`{$userPhotoCol}`, '')) AS foto_guardada";
        } elseif ($estPhotoCol) {
            $photoSelect = "e.`{$estPhotoCol}` AS foto_guardada";
        } elseif ($userPhotoCol) {
            $photoSelect = "u.`{$userPhotoCol}` AS foto_guardada";
        }

        $selectParts = ['e.*', 'u.cedula', 'u.nombres', 'u.apellidos', $photoSelect];
        foreach (['fecha_nacimiento', 'genero', 'direccion', 'telefono', 'edad'] as $uCol) {
            if (in_array($uCol, $userCols, true)) {
                $selectParts[] = "u.`{$uCol}` AS usuario_{$uCol}";
            }
        }

        $joins = ['INNER JOIN usuarios u ON u.id = e.usuario_id'];
        $hasPeriodos = false;
        try {
            $pdo->query("SELECT 1 FROM periodos_lectivos LIMIT 1");
            $hasPeriodos = true;
        } catch (Throwable $e) {
        }
        if ($hasPeriodos && in_array('periodo_id', $estCols, true)) {
            $selectParts[] = 'pl.nombre AS periodo_nombre';
            $joins[] = 'LEFT JOIN periodos_lectivos pl ON pl.id = e.periodo_id';
        }

        $stmt = $pdo->query("SELECT " . implode(', ', $selectParts) . " FROM estudiantes e " . implode(' ', $joins) . " ORDER BY e.id ASC");
        $allRows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $opciones = ['anios' => [], 'menciones' => [], 'grados' => []];
        foreach ($allRows as &$row) {
            $row['foto_data_uri'] = self::resolvePhotoDataUri($row['foto_guardada'] ?? null);
            $row['codigo_unico_calc'] = self::buildUniqueStudentCode(
                (string)($row['cedula'] ?? ''),
                (string)($row['nombres'] ?? ''),
                (string)($row['apellidos'] ?? '')
            );

            $anioVal = trim((string)($row['periodo_nombre'] ?? $row['anio_escolar'] ?? $row['ano_escolar'] ?? ''));
            $mencionVal = trim((string)($row['mencion'] ?? ''));
            $gradoVal = trim((string)($row['nivel_o_carrera'] ?? ''));

            if ($anioVal !== '' && !in_array($anioVal, $opciones['anios'], true)) $opciones['anios'][] = $anioVal;
            if ($mencionVal !== '' && !in_array($mencionVal, $opciones['menciones'], true)) $opciones['menciones'][] = $mencionVal;
            if ($gradoVal !== '' && !in_array($gradoVal, $opciones['grados'], true)) $opciones['grados'][] = $gradoVal;
        }
        unset($row);

        $fAnio = trim($_GET['anio'] ?? '');
        $fMencion = trim($_GET['mencion'] ?? '');
        $fGrado = trim($_GET['grado'] ?? '');
        $fQuery = mb_strtolower(trim($_GET['q'] ?? ''), 'UTF-8');

        $filtered = array_values(array_filter($allRows, static function (array $r) use ($fAnio, $fMencion, $fGrado, $fQuery): bool {
            $anioVal = trim((string)($r['periodo_nombre'] ?? $r['anio_escolar'] ?? $r['ano_escolar'] ?? ''));
            $mencionVal = trim((string)($r['mencion'] ?? ''));
            $gradoVal = trim((string)($r['nivel_o_carrera'] ?? ''));

            if ($fAnio !== '' && $anioVal !== $fAnio) return false;
            if ($fMencion !== '' && $mencionVal !== $fMencion) return false;
            if ($fGrado !== '' && $gradoVal !== $fGrado) return false;

            if ($fQuery !== '') {
                $cedClean = preg_replace('/\D/', '', (string)($r['cedula'] ?? ''));
                $qClean = preg_replace('/\D/', '', $fQuery);
                $haystack = mb_strtolower(
                    ($r['cedula'] ?? '') . ' ' . $cedClean . ' ' . ($r['codigo_unico_calc'] ?? '') . ' ' . ($r['nombres'] ?? '') . ' ' . ($r['apellidos'] ?? ''),
                    'UTF-8'
                );
                if (!str_contains($haystack, $fQuery) && ($qClean === '' || !str_contains($cedClean, $qClean))) {
                    return false;
                }
            }
            return true;
        }));

        $editId = (int)($_GET['edit_id'] ?? 0);
        $editStudent = null;
        if ($editId > 0) {
            foreach ($allRows as $r) {
                if ((int)$r['id'] === $editId) {
                    $editStudent = $r;
                    break;
                }
            }
        }

        return [
            'students' => $filtered,
            'opciones' => $opciones,
            'filtros' => [
                'anio' => $fAnio,
                'mencion' => $fMencion,
                'grado' => $fGrado,
                'q' => trim($_GET['q'] ?? ''),
            ],
            'edit_student' => $editStudent,
            'message' => $message,
            'error' => $error,
        ];
    }

    public static function studentPdf(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'estudiantes.ver');
        $id = (int)($_GET['id'] ?? ($_POST['student_id'] ?? 0));

        $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        $estCols = self::getTableColumns($pdo, 'estudiantes');
        $userCols = self::getTableColumns($pdo, 'usuarios');
        $estPhotoCol = self::findPhotoColumn($estCols);
        $userPhotoCol = self::findPhotoColumn($userCols);

        $photoSelect = 'NULL AS foto_guardada';
        if ($estPhotoCol && $userPhotoCol) {
            $photoSelect = "COALESCE(NULLIF(e.`{$estPhotoCol}`, ''), NULLIF(u.`{$userPhotoCol}`, '')) AS foto_guardada";
        } elseif ($estPhotoCol) {
            $photoSelect = "e.`{$estPhotoCol}` AS foto_guardada";
        } elseif ($userPhotoCol) {
            $photoSelect = "u.`{$userPhotoCol}` AS foto_guardada";
        }

        $stmt = $pdo->prepare(
            "SELECT e.*, u.cedula, u.nombres, u.apellidos, {$photoSelect}
             FROM estudiantes e
             INNER JOIN usuarios u ON u.id = e.usuario_id
             WHERE e.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $savedFullPath = '';
        if ($student) {
            $cedDigits = preg_replace('/\D+/', '', (string)($student['cedula'] ?? ''));
            $student['cedula_fmt'] = $cedDigits !== '' ? number_format((int)$cedDigits, 0, '', '.') : ($student['cedula'] ?? '');
            $student['codigo_unico_calc'] = self::buildUniqueStudentCode(
                (string)($student['cedula'] ?? ''),
                (string)($student['nombres'] ?? ''),
                (string)($student['apellidos'] ?? '')
            );
            $student['foto_data_uri'] = self::resolvePhotoDataUri($student['foto_guardada'] ?? null);

            $fnac = trim((string)($student['fecha_nacimiento'] ?? ''));
            $student['fecha_nac_fmt'] = ($fnac !== '' && !str_starts_with($fnac, '0000-00-00')) ? date('d/m/Y', strtotime($fnac)) : '—';
            $student['edad_fmt'] = ($fnac !== '' && !str_starts_with($fnac, '0000-00-00')) ? (string)(new DateTime($fnac))->diff(new DateTime('today'))->y : (string)($student['edad'] ?? '—');

            $g = mb_strtoupper(trim((string)($student['genero'] ?? $student['sexo'] ?? '')), 'UTF-8');
            $student['genero_fmt'] = ($g === 'M' || str_starts_with($g, 'MASC')) ? 'MASCULINO' : (($g === 'F' || str_starts_with($g, 'FEM') || str_starts_with($g, 'FIM')) ? 'FEMENINA' : ($g !== '' ? $g : '—'));

            $fing = trim((string)($student['fecha_ingreso'] ?? $student['created_at'] ?? ''));
            $student['fecha_ingreso_fmt'] = ($fing !== '' && !str_starts_with($fing, '0000-00-00')) ? date('d/m/Y', strtotime($fing)) : '—';
            $student['anio_acad_fmt'] = trim((string)($student['anio_escolar'] ?? $student['ano_escolar'] ?? '—'));

            $telDigits = preg_replace('/\D/', '', (string)($student['representante_telefono'] ?? $student['telefono'] ?? ''));
            $student['telefono_fmt'] = strlen($telDigits) === 11
                ? substr($telDigits, 0, 4) . '-' . substr($telDigits, 4, 3) . '-' . substr($telDigits, 7, 2) . '-' . substr($telDigits, 9, 2)
                : (trim((string)($student['representante_telefono'] ?? $student['telefono'] ?? '')) !== '' ? trim((string)($student['representante_telefono'] ?? $student['telefono'] ?? '')) : '—');

            $student['direccion_fmt'] = trim((string)($student['direccion'] ?? $student['usuario_direccion'] ?? '—'));
            $student['observacion_fmt'] = trim((string)($student['observacion'] ?? $student['observaciones'] ?? $student['condiciones_medicas'] ?? '—'));

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'save_student_pdf') {
                $savedFullPath = self::writeStudentPdfFile($student, $config, $id);

                if (($_GET['ajax_save_pdf'] ?? '') === '1') {
                    while (ob_get_level() > 0) {
                        @ob_end_clean();
                    }
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'ok' => is_file($savedFullPath),
                        'saved_path' => $savedFullPath,
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
        }

        return [
            'config' => $config,
            'student' => $student,
            'pdf_saved_path' => $savedFullPath,
        ];
    }
}