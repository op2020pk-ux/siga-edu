<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/ultimas_calificaciones.php
$rutaActual = (string)($data['current_route'] ?? 'ultimas_calificaciones');
$pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
$planPorUcLapso = [];

if ($pdo instanceof PDO) {
    try {
        $stmtPlan = $pdo->query("SELECT * FROM plan_evaluacion ORDER BY lapso_corte_id ASC, id ASC");
        if ($stmtPlan) {
            foreach ($stmtPlan->fetchAll(PDO::FETCH_ASSOC) as $peRow) {
                $keyPlan = ((int)($peRow['unidad_curricular_id'] ?? 0)) . '_' . ((int)($peRow['lapso_corte_id'] ?? 0));
                $planPorUcLapso[$keyPlan][] = $peRow;
            }
        }
    } catch (Throwable $e) {
        $planPorUcLapso = [];
    }
}

$filtroBusqueda = trim((string)($_GET['q_calif'] ?? ''));
$mostrarTodos = (($_GET['ver_todo_calif'] ?? '') === '1');
$filtroLower = mb_strtolower($filtroBusqueda, 'UTF-8');

$recentRows = $data['recent'] ?? [];
$recentAgrupadas = [];

foreach ($recentRows as $r) {
    $estId = (int)($r['estudiante_id'] ?? 0);
    $ucId  = (int)($r['unidad_curricular_id'] ?? 0);
    $cedula = (string)($r['cedula'] ?? '');
    $estudianteNombre = trim((string)($r['nombres'] ?? '') . ' ' . (string)($r['apellidos'] ?? ''));
    $materiaNombre = (string)($r['materia_nombre'] ?? $r['materia'] ?? '');

    if ($filtroLower !== '') {
        $coincideCedula = str_contains(mb_strtolower($cedula, 'UTF-8'), $filtroLower);
        $coincideNombre = str_contains(mb_strtolower($estudianteNombre, 'UTF-8'), $filtroLower);
        if (!$coincideCedula && !$coincideNombre) {
            continue;
        }
    }

    $claveGrupo = ($estId > 0 || $ucId > 0)
        ? ($estId . '_' . $ucId)
        : mb_strtolower($cedula . '|' . $estudianteNombre . '|' . $materiaNombre, 'UTF-8');

    if (!isset($recentAgrupadas[$claveGrupo])) {
        $recentAgrupadas[$claveGrupo] = [
            'cedula' => $cedula,
            'estudiante' => $estudianteNombre,
            'materia' => $materiaNombre,
            'lapsos' => [
                1 => null,
                2 => null,
                3 => null,
            ],
            'notas_por_slot' => [
                1 => [],
                2 => [],
                3 => [],
            ],
            'uc_id' => $ucId,
            'lapso_ids' => [
                1 => 0,
                2 => 0,
                3 => 0,
            ],
            'registros' => [],
        ];
    }

    $lapsoRaw = mb_strtolower(trim((string)($r['lapso_nombre'] ?? $r['lapso'] ?? '')), 'UTF-8');
    $ordenLapso = (int)($r['lapso_orden'] ?? $r['orden'] ?? 0);
    $lapsoCorteId = (int)($r['lapso_corte_id'] ?? 0);

    $slot = null;
    if ($ordenLapso === 1 || str_contains($lapsoRaw, '1er') || str_contains($lapsoRaw, 'primer') || str_contains($lapsoRaw, 'lapso 1') || str_contains($lapsoRaw, 'corte i') || $lapsoRaw === '1') {
        $slot = 1;
    } elseif ($ordenLapso === 2 || str_contains($lapsoRaw, '2do') || str_contains($lapsoRaw, 'segundo') || str_contains($lapsoRaw, 'lapso 2') || str_contains($lapsoRaw, 'corte ii') || $lapsoRaw === '2') {
        $slot = 2;
    } elseif ($ordenLapso === 3 || str_contains($lapsoRaw, '3er') || str_contains($lapsoRaw, 'tercer') || str_contains($lapsoRaw, 'lapso 3') || str_contains($lapsoRaw, 'corte iii') || $lapsoRaw === '3') {
        $slot = 3;
    } else {
        foreach ([1, 2, 3] as $posible) {
            if ($recentAgrupadas[$claveGrupo]['lapsos'][$posible] === null) {
                $slot = $posible;
                break;
            }
        }
    }

    $notaFloat = (float)($r['nota'] ?? 0);
    $detalleNota = [
        'id' => (int)($r['id'] ?? 0),
        'lapso_label' => (string)($r['lapso_nombre'] ?? $r['lapso'] ?? ('Lapso / Corte ' . ($slot ?? ''))),
        'nota' => number_format($notaFloat, 2),
        'nota_num' => $notaFloat,
        'observacion' => trim((string)($r['observacion'] ?? '')),
    ];

    if ($slot !== null) {
        if ($recentAgrupadas[$claveGrupo]['lapsos'][$slot] === null) {
            $recentAgrupadas[$claveGrupo]['lapsos'][$slot] = $detalleNota;
        }
        if ($lapsoCorteId > 0) {
            $recentAgrupadas[$claveGrupo]['lapso_ids'][$slot] = $lapsoCorteId;
        }
        $recentAgrupadas[$claveGrupo]['notas_por_slot'][$slot][] = $detalleNota;
    }

    if ($detalleNota['id'] > 0) {
        $recentAgrupadas[$claveGrupo]['registros'][] = $detalleNota;
    }
}

$mostrarTablaCalif = ($filtroLower !== '') || $mostrarTodos;
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <h3 style="margin:0;">Últimas Calificaciones Registradas</h3>
        <form method="get" action="index.php" style="display:flex;gap:8px;align-items:center;margin:0;flex-wrap:wrap;">
            <input type="hidden" name="route" value="<?= htmlspecialchars($rutaActual) ?>">
            <input type="text"
                   name="q_calif"
                   class="form-control"
                   value="<?= htmlspecialchars($filtroBusqueda) ?>"
                   placeholder="Buscar por cédula o nombre..."
                   style="min-width:230px;">
            <button type="submit" class="btn btn-primary">Buscar</button>
            <?php if ($filtroBusqueda !== '' || $mostrarTodos): ?>
                <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>" class="btn btn-secondary">Limpiar</a>
            <?php else: ?>
                <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>&ver_todo_calif=1" class="btn btn-secondary">Ver todos</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($data['message'])): ?><div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div><?php endif; ?>
    <?php if (!empty($data['error'])): ?><div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div><?php endif; ?>

    <?php if (!$mostrarTablaCalif): ?>
        <div class="alert alert-info" style="margin-top:12px;">
            Escribe la <strong>cédula</strong> o el <strong>nombre</strong> del estudiante en el buscador de la derecha para mostrar únicamente sus calificaciones registradas (<?= count($recentRows) ?> registros cargados en total).
        </div>
    <?php elseif (empty($recentAgrupadas)): ?>
        <div class="alert alert-error" style="margin-top:12px;">
            No se encontraron calificaciones para "<strong><?= htmlspecialchars($filtroBusqueda) ?></strong>".
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Estudiante</th>
                        <th>Asignatura / UC</th>
                        <th>Lapso / Corte 1</th>
                        <th>Lapso / Corte 2</th>
                        <th>Lapso / Corte 3</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentAgrupadas as $grupo): ?>
                        <tr>
                            <td><?= htmlspecialchars($grupo['cedula']) ?></td>
                            <td><?= htmlspecialchars($grupo['estudiante']) ?></td>
                            <td><strong><?= htmlspecialchars($grupo['materia']) ?></strong></td>
                            <?php foreach ([1, 2, 3] as $numLapso): ?>
                                <?php
                                $celda = $grupo['lapsos'][$numLapso];
                                $notasSlot = $grupo['notas_por_slot'][$numLapso] ?? [];
                                $lapIdSlot = (int)($grupo['lapso_ids'][$numLapso] ?? 0);
                                $keyPlanSlot = ((int)$grupo['uc_id']) . '_' . $lapIdSlot;
                                $evalsPlanSlot = $planPorUcLapso[$keyPlanSlot] ?? [];
                                $acumuladoPonderado = 0.0;
                                $hayPlan = !empty($evalsPlanSlot) && !empty($notasSlot);

                                if ($hayPlan) {
                                    foreach ($notasSlot as $idxNota => $nItem) {
                                        if (isset($evalsPlanSlot[$idxNota])) {
                                            $pesoPct = (float)$evalsPlanSlot[$idxNota]['ponderacion_pct'];
                                            $acumuladoPonderado += (((float)$nItem['nota_num'] / 20.0) * $pesoPct * 0.20);
                                        }
                                    }
                                }
                                ?>
                                <td style="vertical-align:top;">
                                    <?php if ($celda !== null): ?>
                                        <div><strong><?= htmlspecialchars($celda['nota']) ?></strong></div>
                                        <?php if ($hayPlan && $acumuladoPonderado > 0): ?>
                                            <div style="font-size:0.78rem;color:#0f766e;margin-top:2px;">
                                                Acum. Plan: <strong><?= number_format($acumuladoPonderado, 2) ?> pts</strong>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($celda['observacion'] !== ''): ?>
                                            <div style="font-size:0.82rem;color:#475569;margin-top:2px;"><?= htmlspecialchars($celda['observacion']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">—</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td style="vertical-align:top;">
                                <div style="display:flex;flex-direction:column;gap:5px;">
                                    <?php foreach ($grupo['registros'] as $reg): ?>
                                        <div style="display:flex;align-items:center;gap:5px;white-space:nowrap;">
                                            <span style="font-size:0.75rem;color:#475569;min-width:58px;"><?= htmlspecialchars($reg['lapso_label']) ?>:</span>
                                            <a href="index.php?route=grade_entry&edit_id=<?= $reg['id'] ?>" class="btn btn-accent" style="padding:3px 8px;font-size:0.75rem;">Editar</a>
                                            <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" onsubmit="return confirm('¿Seguro que deseas eliminar esta calificación?');" style="display:inline;margin:0;">
                                                <input type="hidden" name="form_action" value="delete_grade">
                                                <input type="hidden" name="grade_id" value="<?= $reg['id'] ?>">
                                                <button type="submit" class="btn btn-danger" style="padding:3px 8px;font-size:0.75rem;">Eliminar</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>