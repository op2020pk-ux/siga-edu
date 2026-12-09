<?php
// /opt/lampp/htdocs/siga-edu/modules/dashboard/controllers/DashboardController.php
class DashboardController
{
    private static function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->prepare("SHOW TABLES LIKE :tbl");
            $stmt->execute(['tbl' => $table]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function getColumns(PDO $pdo, string $table): array
    {
        if (!self::tableExists($pdo, $table)) {
            return [];
        }
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function index(PDO $pdo, array $currentUser): array
    {
        $stats = [
            'estudiantes_total' => 0,
            'estudiantes_masculinos' => 0,
            'estudiantes_femeninas' => 0,
            'estudiantes_otros' => 0,
            'profesores_total' => 0,
            'grados_menciones_total' => 0,
            'obreros_total' => 0,
            'personal_total' => 0,
            'unidades_curriculares_total' => 0,
            'lapsos_total' => 0,
            'calificaciones_total' => 0,
        ];

        $config = [];

        try {
            if (self::tableExists($pdo, 'configuracion_sistema')) {
                $config = $pdo->query("SELECT * FROM `configuracion_sistema` WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            $config = [];
        }

        // 1. Estudiantes + Masculinos y Femeninas desde la columna `sexo`
        try {
            $estCols = self::getColumns($pdo, 'estudiantes');
            $usrCols = self::getColumns($pdo, 'usuarios');

            if (!empty($estCols)) {
                $stats['estudiantes_total'] = (int)$pdo->query("SELECT COUNT(*) FROM `estudiantes`")->fetchColumn();

                $sexoColEst = in_array('sexo', $estCols, true) ? 'e.`sexo`' : null;
                $sexoColUsr = (!empty($usrCols) && in_array('sexo', $usrCols, true)) ? 'u.`sexo`' : null;
                $sexoExpr = $sexoColEst ?? $sexoColUsr;

                if ($sexoExpr !== null) {
                    $joinSql = ($sexoColEst === null && $sexoColUsr !== null)
                        ? " LEFT JOIN `usuarios` u ON u.id = e.usuario_id "
                        : "";

                    $sqlSexo = "SELECT
                                    SUM(CASE WHEN LOWER(TRIM(COALESCE({$sexoExpr}, ''))) IN ('m', 'masculino', 'varon', 'varón') THEN 1 ELSE 0 END) AS masc,
                                    SUM(CASE WHEN LOWER(TRIM(COALESCE({$sexoExpr}, ''))) IN ('f', 'femenino', 'femenina', 'hembra') THEN 1 ELSE 0 END) AS fem
                                FROM `estudiantes` e {$joinSql}";
                    $rowSexo = $pdo->query($sqlSexo)->fetch(PDO::FETCH_ASSOC) ?: [];
                    $stats['estudiantes_masculinos'] = (int)($rowSexo['masc'] ?? 0);
                    $stats['estudiantes_femeninas'] = (int)($rowSexo['fem'] ?? 0);
                    $stats['estudiantes_otros'] = max(0, $stats['estudiantes_total'] - ($stats['estudiantes_masculinos'] + $stats['estudiantes_femeninas']));
                }

                if (in_array('nivel_o_carrera', $estCols, true)) {
                    $stats['grados_menciones_total'] = (int)$pdo->query(
                        "SELECT COUNT(DISTINCT TRIM(`nivel_o_carrera`)) FROM `estudiantes` WHERE TRIM(COALESCE(`nivel_o_carrera`, '')) <> ''"
                    )->fetchColumn();
                }
            }
        } catch (Throwable $e) {
            // Mantiene contadores seguros si ocurre algún error
        }

        // 2. Unidades Curriculares y respaldo de Grados / Menciones
        try {
            $ucCols = self::getColumns($pdo, 'unidades_curriculares');
            if (!empty($ucCols)) {
                $stats['unidades_curriculares_total'] = (int)$pdo->query("SELECT COUNT(*) FROM `unidades_curriculares`")->fetchColumn();
                if ($stats['grados_menciones_total'] === 0 && in_array('nivel_o_trayecto', $ucCols, true)) {
                    $stats['grados_menciones_total'] = (int)$pdo->query(
                        "SELECT COUNT(DISTINCT TRIM(`nivel_o_trayecto`)) FROM `unidades_curriculares` WHERE TRIM(COALESCE(`nivel_o_trayecto`, '')) <> ''"
                    )->fetchColumn();
                }
            }
        } catch (Throwable $e) {
            // Sin bloqueo
        }

        // 3. Profesores / Docentes y Personal Obrero
        try {
            $fpCols = self::getColumns($pdo, 'fichas_personal');
            $usrCols = self::getColumns($pdo, 'usuarios');

            if (!empty($fpCols) && !empty($usrCols)) {
                $uidCol = in_array('usuario_id', $fpCols, true) ? 'fp.usuario_id' : 'u.id';
                $cargoExpr = in_array('cargo', $fpCols, true) ? "LOWER(TRIM(COALESCE(fp.cargo, '')))" : "''";
                $vinculoExpr = in_array('tipo_vinculo', $usrCols, true) ? "LOWER(TRIM(COALESCE(u.tipo_vinculo, '')))" : "''";

                $stats['personal_total'] = (int)$pdo->query("SELECT COUNT(*) FROM `fichas_personal`")->fetchColumn();

                $stats['profesores_total'] = (int)$pdo->query(
                    "SELECT COUNT(DISTINCT fp.id)
                     FROM `fichas_personal` fp
                     INNER JOIN `usuarios` u ON u.id = {$uidCol}
                     WHERE ({$cargoExpr} LIKE '%docente%' OR {$cargoExpr} LIKE '%profesor%' OR {$vinculoExpr} = 'docente')"
                )->fetchColumn();

                $stats['obreros_total'] = (int)$pdo->query(
                    "SELECT COUNT(DISTINCT fp.id)
                     FROM `fichas_personal` fp
                     INNER JOIN `usuarios` u ON u.id = {$uidCol}
                     WHERE ({$cargoExpr} LIKE '%obrero%' OR {$cargoExpr} LIKE '%mantenimiento%' OR {$cargoExpr} LIKE '%limpieza%' OR {$cargoExpr} LIKE '%aseo%' OR {$cargoExpr} LIKE '%conserje%' OR {$vinculoExpr} = 'obrero')"
                )->fetchColumn();
            }

            if ($stats['obreros_total'] === 0 && !empty($usrCols) && in_array('tipo_vinculo', $usrCols, true)) {
                $stats['obreros_total'] = (int)$pdo->query(
                    "SELECT COUNT(*) FROM `usuarios` WHERE LOWER(TRIM(COALESCE(`tipo_vinculo`, ''))) = 'obrero'"
                )->fetchColumn();
            }

            if ($stats['profesores_total'] === 0 && !empty($usrCols) && in_array('tipo_vinculo', $usrCols, true)) {
                $stats['profesores_total'] = (int)$pdo->query(
                    "SELECT COUNT(*) FROM `usuarios` WHERE LOWER(TRIM(COALESCE(`tipo_vinculo`, ''))) = 'docente'"
                )->fetchColumn();
            }
        } catch (Throwable $e) {
            // Sin bloqueo
        }

        // 4. Lapsos y Calificaciones
        try {
            if (self::tableExists($pdo, 'lapsos_cortes')) {
                $stats['lapsos_total'] = (int)$pdo->query("SELECT COUNT(*) FROM `lapsos_cortes`")->fetchColumn();
            }
        } catch (Throwable $e) {
            // Sin bloqueo
        }

        try {
            if (self::tableExists($pdo, 'calificaciones_estudiante')) {
                $stats['calificaciones_total'] = (int)$pdo->query("SELECT COUNT(*) FROM `calificaciones_estudiante`")->fetchColumn();
            }
        } catch (Throwable $e) {
            // Sin bloqueo
        }

        return [
            'currentUser' => $currentUser,
            'config' => $config,
            'stats' => $stats,
        ];
    }
}