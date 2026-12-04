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
}