<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/boleta_escolar.php
$cfg = $data['config'] ?? [];
$st = $data['student'] ?? [];
$rawRows = $data['rows'] ?? [];

$filasAgrupadas = [];
foreach ($rawRows as $r) {
    $materia = trim((string)($r['materia'] ?? $r['materia_nombre'] ?? 'Asignatura'));
    $lapsoRaw = mb_strtolower(trim((string)($r['lapso'] ?? $r['lapso_nombre'] ?? '')), 'UTF-8');
    $ordenLapso = (int)($r['orden'] ?? $r['lapso_orden'] ?? 0);
    $notaVal = (float)($r['nota'] ?? 0);
    $obsVal = trim((string)($r['observacion'] ?? ''));

    if (!isset($filasAgrupadas[$materia])) {
        $filasAgrupadas[$materia] = [
            'materia' => $materia,
            'lapso_1' => null,
            'lapso_2' => null,
            'lapso_3' => null,
            'notas' => [],
            'observaciones' => [],
        ];
    }

    $slot = null;
    if ($ordenLapso === 1 || str_contains($lapsoRaw, '1er') || str_contains($lapsoRaw, 'primer') || str_contains($lapsoRaw, 'lapso 1') || str_contains($lapsoRaw, 'corte i') || $lapsoRaw === '1') {
        $slot = 'lapso_1';
    } elseif ($ordenLapso === 2 || str_contains($lapsoRaw, '2do') || str_contains($lapsoRaw, 'segundo') || str_contains($lapsoRaw, 'lapso 2') || str_contains($lapsoRaw, 'corte ii') || $lapsoRaw === '2') {
        $slot = 'lapso_2';
    } elseif ($ordenLapso === 3 || str_contains($lapsoRaw, '3er') || str_contains($lapsoRaw, 'tercer') || str_contains($lapsoRaw, 'lapso 3') || str_contains($lapsoRaw, 'corte iii') || $lapsoRaw === '3') {
        $slot = 'lapso_3';
    } else {
        foreach (['lapso_1', 'lapso_2', 'lapso_3'] as $posible) {
            if ($filasAgrupadas[$materia][$posible] === null) {
                $slot = $posible;
                break;
            }
        }
    }

    if ($slot !== null) {
        $filasAgrupadas[$materia][$slot] = $notaVal;
    }

    $filasAgrupadas[$materia]['notas'][] = $notaVal;

    if ($obsVal !== '' && !in_array($obsVal, $filasAgrupadas[$materia]['observaciones'], true)) {
        $filasAgrupadas[$materia]['observaciones'][] = $obsVal;
    }
}
?>
<div class="no-print" style="margin-bottom:14px;display:flex;gap:10px;">
    <button onclick="window.print()" class="btn btn-primary">Imprimir / Guardar PDF</button>
    <a href="index.php?route=grade_progress&estudiante_id=<?= (int)($st['id'] ?? 1) ?>" class="btn btn-secondary">Volver</a>
</div>
<div class="doc-sheet">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #1e3a8a;padding-bottom:12px;">
        <div style="display:flex;gap:12px;align-items:center;">
            <img src="../<?= htmlspecialchars($cfg['logo_url'] ?? 'img_sistema/logo-institucion.png') ?>" alt="Logo" style="width:54px;height:54px;object-fit:contain;">
            <div>
                <h3><?= htmlspecialchars($cfg['nombre_institucion'] ?? 'Institución') ?></h3>
                <small>RIF/Código: <?= htmlspecialchars($cfg['rif_codigo'] ?? '') ?> | Periodo: <?= htmlspecialchars($data['periodo']['nombre'] ?? '') ?></small>
            </div>
        </div>
        <?= QrCodeService::renderBlock($data['codigo_verificacion'] ?? '', 'Boleta') ?>
    </div>
    <h4 style="text-align:center;margin:16px 0;">BOLETÍN DE CALIFICACIONES ESCOLAR</h4>
    <p><strong>Estudiante:</strong> <?= htmlspecialchars(($st['nombres'] ?? '') . ' ' . ($st['apellidos'] ?? '')) ?> | <strong>Cédula:</strong> <?= htmlspecialchars($st['cedula'] ?? '') ?> | <strong>Nivel/Sección:</strong> <?= htmlspecialchars(($st['nivel_o_carrera'] ?? '') . ' - ' . ($st['seccion_o_cohorte'] ?? '')) ?></p>
    <table style="margin-top:14px;width:100%;border-collapse:collapse;">
        <thead>
            <tr>
                <th style="text-align:left;">Área / Asignatura</th>
                <th style="text-align:center;">Lapso 1</th>
                <th style="text-align:center;">Lapso 2</th>
                <th style="text-align:center;">Lapso 3</th>
                <th style="text-align:center;">Promedio</th>
                <th style="text-align:left;">Observación</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($filasAgrupadas)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No hay calificaciones registradas para este estudiante.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($filasAgrupadas as $item): ?>
                    <?php
                    $l1 = $item['lapso_1'] !== null ? number_format($item['lapso_1'], 2) : '—';
                    $l2 = $item['lapso_2'] !== null ? number_format($item['lapso_2'], 2) : '—';
                    $l3 = $item['lapso_3'] !== null ? number_format($item['lapso_3'], 2) : '—';
                    $promMateria = !empty($item['notas'])
                        ? number_format(array_sum($item['notas']) / count($item['notas']), 2)
                        : '—';
                    $obsTexto = !empty($item['observaciones'])
                        ? implode(' | ', $item['observaciones'])
                        : '—';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['materia']) ?></td>
                        <td style="text-align:center;"><?= htmlspecialchars($l1) ?></td>
                        <td style="text-align:center;"><?= htmlspecialchars($l2) ?></td>
                        <td style="text-align:center;"><?= htmlspecialchars($l3) ?></td>
                        <td style="text-align:center;"><strong><?= htmlspecialchars($promMateria) ?></strong></td>
                        <td><?= htmlspecialchars($obsTexto) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <div style="margin-top:18px;display:flex;justify-content:space-between;align-items:center;">
        <div><strong>Promedio General:</strong> <?= htmlspecialchars($data['promedio'] ?? 0) ?> | <strong>Estado:</strong> <?= htmlspecialchars($data['estado'] ?? '') ?></div>
        <div style="text-align:center;">__________________________<br><small><?= htmlspecialchars($cfg['cargo_autoridad'] ?? 'Dirección') ?></small></div>
    </div>
</div>