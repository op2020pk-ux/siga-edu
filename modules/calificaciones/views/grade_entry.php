<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/grade_entry.php
$edit = $data['editing'] ?? null;
$selEst = (int)($edit['estudiante_id'] ?? 0);
$selUc  = (int)($edit['unidad_curricular_id'] ?? 0);
$selLap = (int)($edit['lapso_corte_id'] ?? 0);
$lapsosList = $data['lapsos'] ?? [];
$rutaActual = (string)($data['current_route'] ?? 'grade_entry');
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <h3 style="margin:0;"><?= $edit ? 'Editar Calificación Registrada' : 'Carga de Calificaciones por Estudiante' ?></h3>
        <?php if ($edit): ?>
            <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>" class="btn btn-secondary">Cancelar Edición</a>
        <?php endif; ?>
    </div>
    <?php if (!empty($data['message'])): ?><div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div><?php endif; ?>
    <?php if (!empty($data['error'])): ?><div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div><?php endif; ?>
    <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>">
        <input type="hidden" name="form_action" value="save_grade">
        <div class="grid-3">
            <div class="form-group">
                <label>Estudiante</label>
                <select name="estudiante_id" class="form-control" required>
                    <?php foreach ($data['estudiantes'] as $e): ?>
                        <option value="<?= (int)$e['id'] ?>" <?= (int)$e['id'] === $selEst ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['cedula'] . ' - ' . $e['apellidos'] . ', ' . $e['nombres']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Asignatura / Unidad Curricular</label>
                <select name="unidad_curricular_id" class="form-control" required>
                    <?php foreach ($data['materias'] as $m): ?>
                        <option value="<?= (int)$m['id'] ?>" <?= (int)$m['id'] === $selUc ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['codigo'] . ' - ' . $m['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Lapso / Corte</label>
                <select name="lapso_corte_id" class="form-control" required>
                    <?php if (empty($lapsosList)): ?>
                        <option value="">-- Primero agrega un Lapso / Corte en su sección --</option>
                    <?php else: ?>
                        <?php foreach ($lapsosList as $l): ?>
                            <option value="<?= (int)$l['id'] ?>" <?= (int)$l['id'] === $selLap ? 'selected' : '' ?>>
                                <?= htmlspecialchars($l['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label>Calificación</label>
                <input type="number" step="0.01" name="nota" class="form-control" value="<?= htmlspecialchars((string)($edit['nota'] ?? '')) ?>" required>
            </div>
            <div class="form-group">
                <label>Observación</label>
                <input type="text" name="observacion" class="form-control" value="<?= htmlspecialchars((string)($edit['observacion'] ?? '')) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $edit ? 'Actualizar Nota en Base de Datos' : 'Guardar Nota en Base de Datos' ?></button>
    </form>
</div>