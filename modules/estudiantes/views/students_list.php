<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/views/students_list.php
$nextExpediente = $data['next_expediente'] ?? ('EXP-' . date('Y') . '-0001');
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <h3 style="margin:0;">Expedientes Estudiantiles</h3>
        <form method="get" style="display:flex;gap:8px;margin:0;">
            <input type="hidden" name="route" value="estudiantes">
            <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($data['search'] ?? '') ?>" placeholder="Buscar por cédula, nombre o expediente">
            <button type="submit" class="btn btn-primary">Buscar</button>
        </form>
    </div>

    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Expediente</th>
                    <th>Cédula</th>
                    <th>Estudiante</th>
                    <th>Nivel / Carrera</th>
                    <th>Sección</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['students'] as $s): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($s['codigo_expediente']) ?></strong></td>
                        <td><?= htmlspecialchars($s['cedula']) ?></td>
                        <td><?= htmlspecialchars($s['nombres'] . ' ' . $s['apellidos']) ?></td>
                        <td><?= htmlspecialchars($s['nivel_o_carrera']) ?></td>
                        <td><?= htmlspecialchars($s['seccion_o_cohorte'] ?? '') ?></td>
                        <td><span class="badge"><?= htmlspecialchars(ucfirst($s['estado_academico'] ?? 'activo')) ?></span></td>
                        <td style="white-space:nowrap;">
                            <a href="index.php?route=student_record&id=<?= (int)$s['id'] ?>" class="btn btn-secondary" style="padding:5px 10px;font-size:0.8rem;">Expediente</a>
                            <a href="index.php?route=grade_progress&estudiante_id=<?= (int)$s['id'] ?>" class="btn btn-accent" style="padding:5px 10px;font-size:0.8rem;">Avance</a>
                            <a href="index.php?route=idcard_search&q=<?= urlencode($s['cedula']) ?>" class="btn btn-primary" style="padding:5px 10px;font-size:0.8rem;">Carnet</a>
                            <a href="index.php?route=student_record&id=<?= (int)$s['id'] ?>&edit=1" class="btn btn-secondary" style="padding:5px 10px;font-size:0.8rem;background:#0f766e;color:#fff;">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Registrar Nuevo Estudiante</h3>
    </div>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form_action" value="create_student">

        <div class="grid-3">
            <div class="form-group">
                <label>Cédula</label>
                <input type="text" name="cedula" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Nombres</label>
                <input type="text" name="nombres" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Apellidos</label>
                <input type="text" name="apellidos" class="form-control" required>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Código de Expediente (Automático)</label>
                <input type="text" name="codigo_expediente" class="form-control" value="<?= htmlspecialchars($nextExpediente) ?>" readonly style="background:#f1f5f9;font-weight:600;color:#0f172a;">
            </div>
            <div class="form-group">
                <label>Grado / Año / Carrera</label>
                <input type="text" name="nivel_o_carrera" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Sección / Cohorte</label>
                <input type="text" name="seccion_o_cohorte" class="form-control">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Representante / Contacto</label>
                <input type="text" name="representante_nombre" class="form-control">
            </div>
            <div class="form-group">
                <label>Teléfono Representante</label>
                <input type="text" name="representante_telefono" class="form-control">
            </div>
            <div class="form-group">
                <label>Foto del Estudiante</label>
                <input type="file" name="foto" class="form-control" accept="image/*">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Registrar Estudiante</button>
    </form>
</div>