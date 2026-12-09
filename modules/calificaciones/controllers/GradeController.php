<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/controllers/GradeController.php
class GradeController
{
    private static function getTableColumns(PDO $pdo, string $table): array
    {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function ensureDefaultPeriodoLectivo(PDO $pdo): ?int
    {
        $cols = self::getTableColumns($pdo, 'periodos_lectivos');
        if (empty($cols)) {
            return null;
        }

        try {
            $existing = $pdo->query("SELECT id FROM `periodos_lectivos` ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($existing && isset($existing['id'])) {
                return (int)$existing['id'];
            }

            $year = date('Y');
            $nextYear = $year + 1;
            $fields = [];
            $params = [];

            $candidates = [
                'codigo' => "PER-{$year}-{$nextYear}",
                'nombre' => "Período Lectivo {$year}-{$nextYear}",
                'descripcion' => "Período académico {$year}-{$nextYear}",
                'fecha_inicio' => "{$year}-09-01",
                'fecha_fin' => "{$nextYear}-07-31",
                'estado' => 'activo',
                'activo' => 1,
            ];

            foreach ($candidates as $col => $val) {
                if ($col !== 'id' && in_array($col, $cols, true)) {
                    $fields[$col] = ':' . $col;
                    $params[$col] = $val;
                }
            }

            if (!empty($fields)) {
                $sql = sprintf(
                    "INSERT INTO `periodos_lectivos` (%s) VALUES (%s)",
                    implode(', ', array_map(fn($c) => "`{$c}`", array_keys($fields))),
                    implode(', ', array_values($fields))
                );
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return (int)$pdo->lastInsertId();
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    private static function loadDocentes(PDO $pdo): array
    {
        $docentes = [];

        try {
            $personalCols = self::getTableColumns($pdo, 'fichas_personal');
            $userCols = self::getTableColumns($pdo, 'usuarios');

            if (!empty($personalCols) && !empty($userCols)) {
                $idCol = in_array('id', $personalCols, true) ? 'fp.id' : 'u.id';
                $uidCol = in_array('usuario_id', $personalCols, true) ? 'fp.usuario_id' : 'u.id';
                $cargoExpr = in_array('cargo', $personalCols, true) ? 'fp.cargo' : "''";
                $vinculoExpr = in_array('tipo_vinculo', $userCols, true) ? 'u.tipo_vinculo' : "''";
                $estadoExpr = in_array('estado_cuenta', $userCols, true) ? 'u.estado_cuenta' : "'activo'";

                $sql = "SELECT DISTINCT {$idCol} AS id, u.cedula, u.nombres, u.apellidos, {$cargoExpr} AS cargo, {$vinculoExpr} AS tipo_vinculo
                        FROM `fichas_personal` fp
                        INNER JOIN `usuarios` u ON u.id = {$uidCol}
                        WHERE ({$estadoExpr} = 'activo' OR {$estadoExpr} = '' OR {$estadoExpr} IS NULL)
                          AND (
                              LOWER(COALESCE({$cargoExpr}, '')) LIKE '%docente%'
                              OR LOWER(COALESCE({$cargoExpr}, '')) LIKE '%profesor%'
                              OR LOWER(COALESCE({$vinculoExpr}, '')) LIKE '%docente%'
                              OR LOWER(COALESCE({$vinculoExpr}, '')) LIKE '%profesor%'
                          )
                        ORDER BY u.apellidos ASC, u.nombres ASC";
                $docentes = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {
            $docentes = [];
        }

        if (empty($docentes)) {
            try {
                $userCols = self::getTableColumns($pdo, 'usuarios');
                if (!empty($userCols)) {
                    $vinculoExpr = in_array('tipo_vinculo', $userCols, true) ? "AND LOWER(COALESCE(tipo_vinculo, '')) LIKE '%docente%'" : "";
                    $sqlUsers = "SELECT id, cedula, nombres, apellidos, '' AS cargo
                                 FROM `usuarios`
                                 WHERE 1=1 {$vinculoExpr}
                                 ORDER BY apellidos ASC, nombres ASC";
                    $docentes = $pdo->query($sqlUsers)->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (Throwable $e) {
                $docentes = [];
            }
        }

        return $docentes;
    }

    public static function entry(PDO $pdo, array $currentUser, string $redirectRoute = 'grade_entry'): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'calificaciones.cargar');
        $message = null;
        $error = null;
        $ucMessage = null;
        $ucError = null;
        $lapsoMessage = null;
        $lapsoError = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['form_action'] ?? '';
            $ucAction = $_POST['uc_action'] ?? '';
            $lapsoAction = $_POST['lapso_action'] ?? '';

            if ($action === 'save_grade') {
                $estudianteId = (int)($_POST['estudiante_id'] ?? 0);
                $ucId = (int)($_POST['unidad_curricular_id'] ?? 0);
                $lapsoId = (int)($_POST['lapso_corte_id'] ?? 0);
                $nota = (float)($_POST['nota'] ?? 0);
                $obs = trim($_POST['observacion'] ?? '');

                if ($estudianteId <= 0 || $ucId <= 0 || $lapsoId <= 0) {
                    $error = 'Selecciona estudiante, asignatura/unidad curricular y lapso/corte.';
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO calificaciones_estudiante (estudiante_id, unidad_curricular_id, lapso_corte_id, docente_id, nota, observacion, fecha_carga)
                         VALUES (:est, :uc, :lap, :doc, :nota, :obs, NOW())
                         ON DUPLICATE KEY UPDATE nota = VALUES(nota), observacion = VALUES(observacion), editado_por_id = VALUES(docente_id), fecha_edicion = NOW()"
                    );
                    $stmt->execute([
                        'est' => $estudianteId,
                        'uc' => $ucId,
                        'lap' => $lapsoId,
                        'doc' => (int)$currentUser['id'],
                        'nota' => $nota,
                        'obs' => $obs,
                    ]);
                    $message = 'Calificación guardada o actualizada en la base de datos.';
                }
            } elseif ($action === 'delete_grade') {
                $gradeId = (int)($_POST['grade_id'] ?? 0);
                if ($gradeId > 0) {
                    $del = $pdo->prepare("DELETE FROM calificaciones_estudiante WHERE id = :id");
                    $del->execute(['id' => $gradeId]);
                    $message = 'Calificación eliminada de la base de datos.';
                } else {
                    $error = 'No se pudo identificar la calificación a eliminar.';
                }
            } elseif ($ucAction === 'create_uc') {
                $codigo = trim((string)($_POST['codigo'] ?? ''));
                $nombre = trim((string)($_POST['nombre'] ?? ''));
                $nivelTrayecto = trim((string)($_POST['nivel_o_trayecto'] ?? ''));
                $turno = trim((string)($_POST['turno'] ?? 'Mañana'));
                $estadoUc = trim((string)($_POST['estado'] ?? 'Activa'));
                $docenteIdRaw = trim((string)($_POST['docente_id'] ?? ''));

                if ($codigo === '' || $nombre === '') {
                    $ucError = 'Debes ingresar al menos el código y el nombre de la unidad curricular.';
                } else {
                    try {
                        $ucCols = self::getTableColumns($pdo, 'unidades_curriculares');
                        $fields = [];
                        $params = [];

                        $dataMap = [
                            'codigo' => $codigo,
                            'nombre' => $nombre,
                            'nivel_o_trayecto' => $nivelTrayecto !== '' ? $nivelTrayecto : null,
                            'turno' => $turno !== '' ? $turno : 'Mañana',
                            'modalidad' => $turno !== '' ? $turno : 'Mañana',
                            'estado' => $estadoUc !== '' ? $estadoUc : 'Activa',
                            'creditos' => 0,
                            'horas_semanales' => 0,
                            'docente_id' => ($docenteIdRaw !== '' && ctype_digit($docenteIdRaw) && (int)$docenteIdRaw > 0) ? (int)$docenteIdRaw : null,
                        ];

                        foreach ($dataMap as $col => $val) {
                            if (in_array($col, $ucCols, true)) {
                                $fields[$col] = ':' . $col;
                                $params[$col] = $val;
                            }
                        }

                        $sql = sprintf(
                            "INSERT INTO `unidades_curriculares` (%s) VALUES (%s)",
                            implode(', ', array_map(fn($c) => "`{$c}`", array_keys($fields))),
                            implode(', ', array_values($fields))
                        );

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $ucMessage = "Unidad curricular «{$codigo} - {$nombre}» registrada correctamente.";
                    } catch (Throwable $e) {
                        $ucError = 'Error al guardar la unidad curricular: ' . $e->getMessage();
                    }
                }
            } elseif ($ucAction === 'delete_uc') {
                $ucId = (int)($_POST['uc_id'] ?? 0);
                if ($ucId > 0) {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM `unidades_curriculares` WHERE id = :id");
                        $stmt->execute(['id' => $ucId]);
                        $ucMessage = 'Unidad curricular eliminada correctamente.';
                    } catch (Throwable $e) {
                        $ucError = 'No se pudo eliminar (puede estar asociada a calificaciones): ' . $e->getMessage();
                    }
                }
            } elseif ($lapsoAction === 'create_lapso') {
                $nombreLapso = trim((string)($_POST['lapso_nombre'] ?? ''));
                $ordenLapso = (int)($_POST['lapso_orden'] ?? 1);
                $ponderacion = trim((string)($_POST['lapso_ponderacion'] ?? ''));

                if ($nombreLapso === '') {
                    $lapsoError = 'Debes indicar el nombre del lapso o corte (ej. 1er Lapso o Corte I).';
                } else {
                    try {
                        $lapsoCols = self::getTableColumns($pdo, 'lapsos_cortes');
                        $periodoId = self::ensureDefaultPeriodoLectivo($pdo);

                        $estadoValido = null;
                        if (in_array('estado', $lapsoCols, true)) {
                            $colInfo = $pdo->query("SHOW COLUMNS FROM `lapsos_cortes` LIKE 'estado'")->fetch(PDO::FETCH_ASSOC);
                            $colType = strtolower((string)($colInfo['Type'] ?? ''));
                            $defaultVal = $colInfo['Default'] ?? null;

                            if ($defaultVal !== null && $defaultVal !== '') {
                                $estadoValido = (string)$defaultVal;
                            } elseif (preg_match_all("/'([^']+)'/", $colType, $matches) && !empty($matches[1])) {
                                foreach (['activo', 'abierto', 'habilitado', 'vigente'] as $preferido) {
                                    if (in_array($preferido, $matches[1], true)) {
                                        $estadoValido = $preferido;
                                        break;
                                    }
                                }
                                if ($estadoValido === null) {
                                    $estadoValido = $matches[1][0];
                                }
                            } else {
                                $estadoValido = 'activo';
                            }
                        }

                        $fields = [];
                        $params = [];

                        $dataMap = [
                            'periodo_lectivo_id' => $periodoId,
                            'periodo_id' => $periodoId,
                            'nombre' => $nombreLapso,
                            'titulo' => $nombreLapso,
                            'orden' => max(1, $ordenLapso),
                            'numero' => max(1, $ordenLapso),
                            'ponderacion' => ($ponderacion !== '' && is_numeric($ponderacion)) ? (float)$ponderacion : null,
                            'porcentaje' => ($ponderacion !== '' && is_numeric($ponderacion)) ? (float)$ponderacion : null,
                            'estado' => $estadoValido,
                        ];

                        foreach ($dataMap as $col => $val) {
                            if ($col === 'estado' && $val === null) {
                                continue;
                            }
                            if (in_array($col, $lapsoCols, true)) {
                                $fields[$col] = ':' . $col;
                                $params[$col] = $val;
                            }
                        }

                        $sql = sprintf(
                            "INSERT INTO `lapsos_cortes` (%s) VALUES (%s)",
                            implode(', ', array_map(fn($c) => "`{$c}`", array_keys($fields))),
                            implode(', ', array_values($fields))
                        );

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $lapsoMessage = "Lapso / Corte «{$nombreLapso}» agregado correctamente.";
                    } catch (Throwable $e) {
                        $lapsoError = 'Error al guardar el lapso/corte: ' . $e->getMessage();
                    }
                }
            } elseif ($lapsoAction === 'delete_lapso') {
                $lapsoIdDel = (int)($_POST['lapso_id'] ?? 0);
                if ($lapsoIdDel > 0) {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM `lapsos_cortes` WHERE id = :id");
                        $stmt->execute(['id' => $lapsoIdDel]);
                        $lapsoMessage = 'Lapso / Corte eliminado correctamente.';
                    } catch (Throwable $e) {
                        $lapsoError = 'No se pudo eliminar (puede tener calificaciones asociadas): ' . $e->getMessage();
                    }
                }
            }
        }

        $editingGrade = null;
        $editId = (int)($_GET['edit_id'] ?? 0);
        if ($editId > 0) {
            $stmtEdit = $pdo->prepare("SELECT * FROM calificaciones_estudiante WHERE id = :id LIMIT 1");
            $stmtEdit->execute(['id' => $editId]);
            $editingGrade = $stmtEdit->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $estudiantes = $pdo->query(
            "SELECT e.id, e.codigo_expediente, u.cedula, u.nombres, u.apellidos
             FROM estudiantes e INNER JOIN usuarios u ON u.id = e.usuario_id ORDER BY u.apellidos ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $materias = $pdo->query("SELECT * FROM unidades_curriculares ORDER BY codigo ASC")->fetchAll(PDO::FETCH_ASSOC);

        $lapsoCols = self::getTableColumns($pdo, 'lapsos_cortes');
        $orderLapso = in_array('orden', $lapsoCols, true) ? 'orden ASC, id ASC' : 'id ASC';
        $lapsos = $pdo->query("SELECT * FROM lapsos_cortes ORDER BY {$orderLapso}")->fetchAll(PDO::FETCH_ASSOC);

        $recent = $pdo->query(
            "SELECT c.*, u.nombres, u.apellidos, u.cedula, uc.nombre AS materia_nombre, lc.nombre AS lapso_nombre
             FROM calificaciones_estudiante c
             INNER JOIN estudiantes e ON e.id = c.estudiante_id
             INNER JOIN usuarios u ON u.id = e.usuario_id
             INNER JOIN unidades_curriculares uc ON uc.id = c.unidad_curricular_id
             INNER JOIN lapsos_cortes lc ON lc.id = c.lapso_corte_id
             ORDER BY c.fecha_carga DESC LIMIT 25"
        )->fetchAll(PDO::FETCH_ASSOC);

        $docentes = self::loadDocentes($pdo);
        $docenteMap = [];
        foreach ($docentes as $doc) {
            $docId = (int)($doc['id'] ?? 0);
            if ($docId > 0) {
                $docenteMap[$docId] = trim(($doc['cedula'] ?? '') . ' - ' . ($doc['apellidos'] ?? '') . ', ' . ($doc['nombres'] ?? ''));
            }
        }

        $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'current_route' => $redirectRoute,
            'config' => $config,
            'estudiantes' => $estudiantes,
            'materias' => $materias,
            'lapsos' => $lapsos,
            'recent' => $recent,
            'editing' => $editingGrade,
            'message' => $message,
            'error' => $error,
            'unidadesCurriculares' => $materias,
            'docentes' => $docentes,
            'docenteMap' => $docenteMap,
            'ucMessage' => $ucMessage,
            'ucError' => $ucError,
            'lapsoMessage' => $lapsoMessage,
            'lapsoError' => $lapsoError,
        ];
    }

    public static function progress(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'calificaciones.reportes');
        $estudianteId = (int)($_GET['estudiante_id'] ?? 1);

        $students = $pdo->query(
            "SELECT e.id, u.cedula, u.nombres, u.apellidos, e.nivel_o_carrera, e.seccion_o_cohorte
             FROM estudiantes e INNER JOIN usuarios u ON u.id = e.usuario_id ORDER BY u.apellidos ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $stmtEst = $pdo->prepare(
            "SELECT e.*, u.cedula, u.nombres, u.apellidos
             FROM estudiantes e INNER JOIN usuarios u ON u.id = e.usuario_id WHERE e.id = :id"
        );
        $stmtEst->execute(['id' => $estudianteId]);
        $student = $stmtEst->fetch(PDO::FETCH_ASSOC);

        $stmtGrades = $pdo->prepare(
            "SELECT c.*, uc.codigo, uc.nombre AS materia, uc.creditos, lc.nombre AS lapso
             FROM calificaciones_estudiante c
             INNER JOIN unidades_curriculares uc ON uc.id = c.unidad_curricular_id
             INNER JOIN lapsos_cortes lc ON lc.id = c.lapso_corte_id
             WHERE c.estudiante_id = :eid
             ORDER BY uc.codigo ASC, lc.orden ASC"
        );
        $stmtGrades->execute(['eid' => $estudianteId]);
        $grades = $stmtGrades->fetchAll(PDO::FETCH_ASSOC);

        $avg = 0.0;
        if (!empty($grades)) {
            $sum = array_sum(array_map(fn($g) => (float)$g['nota'], $grades));
            $avg = round($sum / count($grades), 2);
        }

        return ['students' => $students, 'student' => $student, 'grades' => $grades, 'promedio' => $avg, 'estudiante_id' => $estudianteId];
    }
}