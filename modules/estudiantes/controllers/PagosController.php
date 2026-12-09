<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/controllers/PagosController.php
class PagosController
{
    private static function ensurePaymentsTable(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS pagos_estudiantes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                estudiante_id INT NOT NULL,
                cedula VARCHAR(32) NOT NULL DEFAULT '',
                codigo_unico VARCHAR(32) NOT NULL DEFAULT '',
                concepto VARCHAR(120) NOT NULL,
                monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tipo_pago VARCHAR(40) NOT NULL,
                referencia_bancaria VARCHAR(100) NULL,
                observacion VARCHAR(255) NULL,
                registrado_por INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pago_estudiante (estudiante_id),
                INDEX idx_pago_cedula (cedula)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public static function index(PDO $pdo, array $currentUser): array
    {
        Rbac::requirePermission($pdo, $currentUser, 'estudiantes.ver');
        self::ensurePaymentsTable($pdo);

        $config = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        $message = null;
        $error = null;
        $lastPayment = null;

        $estCols = [];
        $userCols = [];
        try {
            $estCols = array_column($pdo->query("SHOW COLUMNS FROM `estudiantes`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
            $userCols = array_column($pdo->query("SHOW COLUMNS FROM `usuarios`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        } catch (Throwable $e) {
        }

        $estPhoto = null;
        foreach (['foto_url', 'foto', 'imagen', 'imagen_url', 'avatar'] as $c) {
            if (in_array($c, $estCols, true)) { $estPhoto = $c; break; }
        }
        $userPhoto = null;
        foreach (['foto_url', 'foto', 'imagen', 'imagen_url', 'avatar'] as $c) {
            if (in_array($c, $userCols, true)) { $userPhoto = $c; break; }
        }

        $photoSelect = 'NULL AS foto_guardada';
        if ($estPhoto && $userPhoto) {
            $photoSelect = "COALESCE(NULLIF(e.`{$estPhoto}`, ''), NULLIF(u.`{$userPhoto}`, '')) AS foto_guardada";
        } elseif ($estPhoto) {
            $photoSelect = "e.`{$estPhoto}` AS foto_guardada";
        } elseif ($userPhoto) {
            $photoSelect = "u.`{$userPhoto}` AS foto_guardada";
        }

        $stmtEst = $pdo->query(
            "SELECT e.*, u.cedula, u.nombres, u.apellidos, {$photoSelect}
             FROM estudiantes e
             INNER JOIN usuarios u ON u.id = e.usuario_id
             ORDER BY u.apellidos ASC, u.nombres ASC"
        );
        $students = $stmtEst ? $stmtEst->fetchAll(PDO::FETCH_ASSOC) : [];

        $menciones = [];
        foreach ($students as &$st) {
            $st['foto_data_uri'] = method_exists('StudentController', 'resolvePhotoDataUri')
                ? StudentController::resolvePhotoDataUri($st['foto_guardada'] ?? null)
                : null;
            $st['codigo_unico_calc'] = method_exists('StudentController', 'buildUniqueStudentCode')
                ? StudentController::buildUniqueStudentCode((string)($st['cedula'] ?? ''), (string)($st['nombres'] ?? ''), (string)($st['apellidos'] ?? ''))
                : '';

            $mVal = trim((string)($st['mencion'] ?? ''));
            if ($mVal !== '' && !in_array($mVal, $menciones, true)) {
                $menciones[] = $mVal;
            }
        }
        unset($st);

        $fMencion = trim((string)($_GET['mencion'] ?? ''));
        $fCedula = trim((string)($_GET['cedula_q'] ?? ''));
        $studentId = (int)($_POST['student_id'] ?? ($_GET['student_id'] ?? 0));

        if ($studentId <= 0 && $fCedula !== '') {
            $qDigits = preg_replace('/\D+/', '', $fCedula);
            foreach ($students as $st) {
                $sCed = (string)($st['cedula'] ?? '');
                $sDig = preg_replace('/\D+/', '', $sCed);
                if (stripos($sCed, $fCedula) !== false || ($qDigits !== '' && strpos($sDig, $qDigits) !== false)) {
                    $studentId = (int)$st['id'];
                    break;
                }
            }
        }

        $selectedStudent = null;
        foreach ($students as $st) {
            if ((int)$st['id'] === $studentId) {
                $selectedStudent = $st;
                break;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'create_payment') {
            $concepto = trim((string)($_POST['concepto'] ?? ''));
            $monto = (float)($_POST['monto'] ?? 0);
            $tipoPago = trim((string)($_POST['tipo_pago'] ?? ''));
            $referencia = trim((string)($_POST['referencia_bancaria'] ?? ''));
            $observacion = trim((string)($_POST['observacion'] ?? ''));

            $tiposPermitidos = ['Efectivo', 'Pago Móvil', '$ Divisa', 'Transferencia'];

            if (!$selectedStudent) {
                $error = 'Debes seleccionar un estudiante antes de registrar el pago.';
            } elseif ($concepto === '') {
                $error = 'Debes indicar el concepto a pagar.';
            } elseif ($monto <= 0) {
                $error = 'El monto a pagar debe ser mayor a cero.';
            } elseif (!in_array($tipoPago, $tiposPermitidos, true)) {
                $error = 'Selecciona un tipo de pago válido.';
            } elseif (in_array($tipoPago, ['Pago Móvil', 'Transferencia'], true) && $referencia === '') {
                $error = 'Debes ingresar la referencia bancaria para ' . $tipoPago . '.';
            } else {
                $cedVal = (string)($selectedStudent['cedula'] ?? '');
                $codVal = (string)($selectedStudent['codigo_unico_calc'] ?? '');

                $ins = $pdo->prepare(
                    "INSERT INTO pagos_estudiantes
                        (estudiante_id, cedula, codigo_unico, concepto, monto, tipo_pago, referencia_bancaria, observacion, registrado_por)
                     VALUES
                        (:est_id, :ced, :cod, :concepto, :monto, :tipo, :ref, :obs, :user_id)"
                );
                $ins->execute([
                    'est_id' => (int)$selectedStudent['id'],
                    'ced' => $cedVal,
                    'cod' => $codVal,
                    'concepto' => $concepto,
                    'monto' => $monto,
                    'tipo' => $tipoPago,
                    'ref' => $referencia !== '' ? $referencia : null,
                    'obs' => $observacion !== '' ? $observacion : null,
                    'user_id' => (int)($currentUser['id'] ?? 0) ?: null,
                ]);

                $newId = (int)$pdo->lastInsertId();
                $message = 'Pago registrado correctamente (Recibo #' . str_pad((string)$newId, 6, '0', STR_PAD_LEFT) . ').';

                $stmtOne = $pdo->prepare(
                    "SELECT p.*, u.nombres, u.apellidos
                     FROM pagos_estudiantes p
                     LEFT JOIN estudiantes e ON e.id = p.estudiante_id
                     LEFT JOIN usuarios u ON u.id = e.usuario_id
                     WHERE p.id = :id LIMIT 1"
                );
                $stmtOne->execute(['id' => $newId]);
                $lastPayment = $stmtOne->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($lastPayment) {
                    $lastPayment['fecha_pago_fmt'] = date('d/m/Y H:i', strtotime((string)$lastPayment['created_at']));
                }
            }
        }

        $stmtList = $pdo->query(
            "SELECT p.*, u.nombres, u.apellidos
             FROM pagos_estudiantes p
             LEFT JOIN estudiantes e ON e.id = p.estudiante_id
             LEFT JOIN usuarios u ON u.id = e.usuario_id
             ORDER BY p.id DESC LIMIT 100"
        );
        $payments = $stmtList ? $stmtList->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($payments as &$pRow) {
            $pRow['fecha_pago_fmt'] = !empty($pRow['created_at']) ? date('d/m/Y H:i', strtotime((string)$pRow['created_at'])) : date('d/m/Y');
        }
        unset($pRow);

        return [
            'config' => $config,
            'students' => $students,
            'menciones' => $menciones,
            'selected_student' => $selectedStudent,
            'mencion' => $fMencion,
            'cedula_q' => $fCedula,
            'payments' => $payments,
            'last_payment' => $lastPayment,
            'message' => $message,
            'error' => $error,
        ];
    }
}