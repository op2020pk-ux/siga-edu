<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/grade_progress.php
?>
<div class="card">
    <div class="card-header">
        <h3>Avance Académico del Estudiante</h3>
        <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="route" value="grade_progress">
            <select name="estudiante_id" class="form-control" onchange="this.form.submit()">
                <?php foreach ($data['students'] as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)$data['estudiante_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['cedula'] . ' - ' . $s['apellidos'] . ', ' . $s['nombres']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a class="btn btn-primary" href="index.php?route=boleta_escolar&estudiante_id=<?= (int)$data['estudiante_id'] ?>">Boleta Escolar</a>
            <a class="btn btn-accent" href="index.php?route=control_estudio&estudiante_id=<?= (int)$data['estudiante_id'] ?>">Control de Estudio</a>
        </form>
    </div>
    <?php if (!empty($data['student'])): ?>
        <p><strong>Estudiante:</strong> <?= htmlspecialchars($data['student']['nombres'] . ' ' . $data['student']['apellidos']) ?> | <strong>Promedio Actual:</strong> <span class="badge badge-success"><?= htmlspecialchars($data['promedio']) ?></span></p>
    <?php endif; ?>
    <div class="table-wrap" style="margin-top:14px;">
        <table>
            <thead><tr><th>Código</th><th>Asignatura / UC</th><th>Lapso / Corte</th><th>Nota</th><th>Observación</th></tr></thead>
            <tbody>
                <?php foreach ($data['grades'] as $g): ?>
                    <tr>
                        <td><?= htmlspecialchars($g['codigo']) ?></td>
                        <td><?= htmlspecialchars($g['materia']) ?></td>
                        <td><?= htmlspecialchars($g['lapso']) ?></td>
                        <td><strong><?= htmlspecialchars($g['nota']) ?></strong></td>
                        <td><?= htmlspecialchars($g['observacion'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>