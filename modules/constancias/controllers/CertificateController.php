<?php
// /opt/lampp/htdocs/siga-edu/modules/constancias/controllers/CertificateController.php
class CertificateController
{
    public static function requestCertificate(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'constancias.emitir');
        $students = $pdo->query(
            "SELECT e.id, e.codigo_expediente, u.cedula, u.nombres, u.apellidos
             FROM estudiantes e INNER JOIN usuarios u ON u.id = e.usuario_id ORDER BY u.apellidos ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $periodos = $pdo->query("SELECT * FROM periodos_lectivos ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        return ['students' => $students, 'periodos' => $periodos];
    }

    public static function printCertificate(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'constancias.emitir');
        $estudianteId = (int)($_GET['estudiante_id'] ?? $_POST['estudiante_id'] ?? 1);
        $periodoId = (int)($_GET['periodo_id'] ?? $_POST['periodo_id'] ?? 1);
        $motivo = trim($_POST['motivo_solicitud'] ?? $_GET['motivo_solicitud'] ?? 'trámites académicos y administrativos');
        $dirigidaA = trim($_POST['dirigida_a'] ?? $_GET['dirigida_a'] ?? 'A quien pueda interesar');

        $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        $stmtPer = $pdo->prepare("SELECT * FROM periodos_lectivos WHERE id = :pid");
        $stmtPer->execute(['pid' => $periodoId]);
        $periodo = $stmtPer->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare(
            "SELECT e.*, u.cedula, u.nombres, u.apellidos
             FROM estudiantes e INNER JOIN usuarios u ON u.id = e.usuario_id WHERE e.id = :id"
        );
        $stmt->execute(['id' => $estudianteId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        $code = QrCodeService::generateToken('CONST', ($student['cedula'] ?? '0') . '-' . $estudianteId);

        if ($student) {
            $ins = $pdo->prepare(
                "INSERT INTO constancias_estudio (estudiante_id, periodo_id, motivo_solicitud, dirigida_a, codigo_verificacion, emitida_por_id)
                 VALUES (:eid, :pid, :mot, :dir, :cod, :uid)"
            );
            $ins->execute([
                'eid' => $estudianteId,
                'pid' => $periodoId,
                'mot' => $motivo,
                'dir' => $dirigidaA,
                'cod' => $code,
                'uid' => (int)$currentUser['id'],
            ]);
        }

        return [
            'config' => $config,
            'periodo' => $periodo,
            'student' => $student,
            'motivo' => $motivo,
            'dirigida_a' => $dirigidaA,
            'codigo_verificacion' => $code,
        ];
    }
}