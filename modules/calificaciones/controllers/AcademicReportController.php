<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/controllers/AcademicReportController.php
class AcademicReportController
{
    public static function buildReportData(PDO $pdo, array $currentUser, string $tipoReporte): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'calificaciones.reportes');
        $estudianteId = (int)($_GET['estudiante_id'] ?? 1);
        $periodoId = (int)($_GET['periodo_id'] ?? 1);

        $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        $stmtPer = $pdo->prepare("SELECT * FROM periodos_lectivos WHERE id = :pid");
        $stmtPer->execute(['pid' => $periodoId]);
        $periodo = $stmtPer->fetch(PDO::FETCH_ASSOC);

        $stmtEst = $pdo->prepare(
            "SELECT e.*, u.cedula, u.nombres, u.apellidos
             FROM estudiantes e INNER JOIN usuarios u ON u.id = e.usuario_id WHERE e.id = :id"
        );
        $stmtEst->execute(['id' => $estudianteId]);
        $student = $stmtEst->fetch(PDO::FETCH_ASSOC);

        $stmtRows = $pdo->prepare(
            "SELECT uc.codigo, uc.nombre AS materia, uc.creditos, lc.nombre AS lapso, c.nota, c.observacion
             FROM calificaciones_estudiante c
             INNER JOIN unidades_curriculares uc ON uc.id = c.unidad_curricular_id
             INNER JOIN lapsos_cortes lc ON lc.id = c.lapso_corte_id
             WHERE c.estudiante_id = :eid
             ORDER BY uc.codigo ASC, lc.orden ASC"
        );
        $stmtRows->execute(['eid' => $estudianteId]);
        $rows = $stmtRows->fetchAll(PDO::FETCH_ASSOC);

        $avg = 0.0;
        if (!empty($rows)) {
            $avg = round(array_sum(array_map(fn($r) => (float)$r['nota'], $rows)) / count($rows), 2);
        }
        $estado = $avg >= 10 ? 'Aprobado / Regular' : 'En Seguimiento';
        $code = QrCodeService::generateToken($tipoReporte === 'boleta_escolar' ? 'BOL' : 'CTRL', ($student['cedula'] ?? '0') . '-' . $estudianteId);

        if ($student) {
            $ins = $pdo->prepare(
                "INSERT INTO boletas_control_estudio (estudiante_id, periodo_id, tipo_reporte, promedio_general, estado_academico, codigo_verificacion, generado_por_id)
                 VALUES (:eid, :pid, :tipo, :prom, :est, :cod, :gid)"
            );
            $ins->execute([
                'eid' => $estudianteId,
                'pid' => $periodoId,
                'tipo' => $tipoReporte,
                'prom' => $avg,
                'est' => $estado,
                'cod' => $code,
                'gid' => (int)$currentUser['id'],
            ]);
        }

        return [
            'config' => $config,
            'periodo' => $periodo,
            'student' => $student,
            'rows' => $rows,
            'promedio' => $avg,
            'estado' => $estado,
            'codigo_verificacion' => $code,
        ];
    }
}