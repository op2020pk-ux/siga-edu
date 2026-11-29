<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/control_estudio.php
$cfg = $data['config'] ?? [];
$st = $data['student'] ?? [];
$rawRows = $data['rows'] ?? [];

$pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);

// 1. Calcular el puesto (orden) según el promedio total de cada estudiante en el mismo grado/año/carrera
$puestoLineaPrincipal = '—';
$puestoLineaLugar = '';
$nivelActual = trim((string)($st['nivel_o_carrera'] ?? ''));
$nivelNormalizado = preg_replace('/\s+/', '', mb_strtolower($nivelActual, 'UTF-8'));
$estudianteActualId = (int)($st['id'] ?? 0);

if ($pdo instanceof PDO && $estudianteActualId > 0) {
    try {
        $sqlRank = "SELECT e.id,
                           ROUND(AVG(c.nota), 2) AS prom_total
                    FROM estudiantes e
                    INNER JOIN calificaciones_estudiante c ON c.estudiante_id = e.id
                    WHERE (
                        :nivel_norm = ''
                        OR REPLACE(LOWER(TRIM(COALESCE(e.nivel_o_carrera, ''))), ' ', '') = :nivel_norm
                    )
                    GROUP BY e.id
                    ORDER BY prom_total DESC, e.id ASC";
        $stmtRank = $pdo->prepare($sqlRank);
        $stmtRank->execute(['nivel_norm' => $nivelNormalizado]);
        $ranking = $stmtRank->fetchAll(PDO::FETCH_ASSOC);

        $posicion = 0;
        foreach ($ranking as $idx => $itemRank) {
            if ((int)$itemRank['id'] === $estudianteActualId) {
                $posicion = $idx + 1;
                break;
            }
        }

        if ($posicion > 0) {
            $totalEvaluados = count($ranking);
            $puestoLineaPrincipal = "{$posicion}° de {$totalEvaluados}";
            $puestoLineaLugar = match ($posicion) {
                1 => '1er Lugar',
                2 => '2do Lugar',
                3 => '3er Lugar',
                default => "{$posicion}° Lugar",
            };
        }
    } catch (Throwable $e) {
        $puestoLineaPrincipal = '—';
        $puestoLineaLugar = '';
    }
}

// 2. Obtener mapa de profesores asignados a cada unidad curricular
$profesorPorCodigo = [];
$profesorPorNombre = [];

if ($pdo instanceof PDO) {
    try {
        $sqlProf = "SELECT uc.codigo, uc.nombre AS uc_nombre,
                           TRIM(CONCAT(COALESCE(u.nombres, ''), ' ', COALESCE(u.apellidos, ''))) AS prof_nombre
                    FROM unidades_curriculares uc
                    LEFT JOIN fichas_personal fp ON fp.id = uc.docente_id
                    LEFT JOIN usuarios u ON u.id = COALESCE(fp.usuario_id, uc.docente_id)";
        foreach ($pdo->query($sqlProf)->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
            $profName = trim((string)($pRow['prof_nombre'] ?? ''));
            if ($profName !== '') {
                if (!empty($pRow['codigo'])) {
                    $profesorPorCodigo[trim((string)$pRow['codigo'])] = $profName;
                }
                if (!empty($pRow['uc_nombre'])) {
                    $profesorPorNombre[mb_strtolower(trim((string)$pRow['uc_nombre']), 'UTF-8')] = $profName;
                }
            }
        }
    } catch (Throwable $e) {
        // Continúa sin detener la vista si varía alguna columna
    }
}

// 3. Agrupar calificaciones por unidad curricular en una sola fila
$ucAgrupadas = [];
foreach ($rawRows as $r) {
    $codigo = trim((string)($r['codigo'] ?? '—'));
    $materia = trim((string)($r['materia'] ?? $r['materia_nombre'] ?? 'Unidad Curricular'));
    $clave = mb_strtolower($codigo . '|' . $materia, 'UTF-8');
    $notaVal = (float)($r['nota'] ?? 0);

    $profesorFila = trim((string)($r['profesor'] ?? $r['docente'] ?? ''));
    if ($profesorFila === '') {
        $profesorFila = $profesorPorCodigo[$codigo]
            ?? $profesorPorNombre[mb_strtolower($materia, 'UTF-8')]
            ?? 'Por asignar';
    }

    if (!isset($ucAgrupadas[$clave])) {
        $ucAgrupadas[$clave] = [
            'codigo' => $codigo,
            'materia' => $materia,
            'profesor' => $profesorFila,
            'notas' => [],
        ];
    }

    $ucAgrupadas[$clave]['notas'][] = number_format($notaVal, 2);
}
?>
<div class="no-print" style="margin-bottom:14px;display:flex;gap:10px;">
    <button onclick="window.print()" class="btn btn-primary">Imprimir / Guardar PDF</button>
    <a href="index.php?route=grade_progress&estudiante_id=<?= (int)($st['id'] ?? 1) ?>" class="btn btn-secondary">Volver</a>
</div>
<div class="doc-sheet">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #0f172a;padding-bottom:12px;">
        <div>
            <h3><?= htmlspecialchars($cfg['nombre_institucion'] ?? 'Institución Universitaria') ?></h3>
            <small>CONTROL DE ESTUDIO / RÉCORD ACADÉMICO - <?= htmlspecialchars($data['periodo']['nombre'] ?? '') ?></small>
        </div>
        <?= QrCodeService::renderBlock($data['codigo_verificacion'] ?? '', 'Control') ?>
    </div>
    <p style="margin-top:14px;"><strong>Estudiante:</strong> <?= htmlspecialchars(($st['nombres'] ?? '') . ' ' . ($st['apellidos'] ?? '')) ?> | <strong>Cédula:</strong> <?= htmlspecialchars($st['cedula'] ?? '') ?> | <strong>Carrera/Programa:</strong> <?= htmlspecialchars($st['nivel_o_carrera'] ?? '') ?></p>
    <table style="margin-top:14px;width:100%;border-collapse:collapse;">
        <thead>
            <tr>
                <th style="text-align:left;">Código</th>
                <th style="text-align:left;">Unidad Curricular</th>
                <th style="text-align:left;">Profesor</th>
                <th style="text-align:center;">Corte / Periodo</th>
                <th style="text-align:center;">Calificación</th>
                <th style="text-align:center;">Promedio estudiantil</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($ucAgrupadas)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No hay calificaciones registradas para este estudiante.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($ucAgrupadas as $item): ?>
                    <?php
                    $notasSeparadas = implode(' | ', $item['notas']);
                    $nums = array_map('floatval', $item['notas']);
                    $promUc = !empty($nums) ? number_format(array_sum($nums) / count($nums), 2) : '—';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['codigo']) ?></td>
                        <td><?= htmlspecialchars($item['materia']) ?></td>
                        <td><?= htmlspecialchars($item['profesor']) ?></td>
                        <td style="text-align:center;"><?= htmlspecialchars($notasSeparadas) ?></td>
                        <td style="text-align:center;"><strong><?= htmlspecialchars($promUc) ?></strong></td>
                        <td style="text-align:center;line-height:1.35;">
                            <strong><?= htmlspecialchars($puestoLineaPrincipal) ?></strong>
                            <?php if ($puestoLineaLugar !== ''): ?>
                                <br><span><?= htmlspecialchars($puestoLineaLugar) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <p style="margin-top:16px;"><strong>Índice / Promedio:</strong> <?= htmlspecialchars($data['promedio'] ?? 0) ?> — <strong>Estatus:</strong> <?= htmlspecialchars($data['estado'] ?? '') ?></p>
</div>