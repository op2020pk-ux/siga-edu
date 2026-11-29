<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/views/student_record.php
$s = $data['student'] ?? null;
$editMode = !empty($data['edit_mode']);
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <h3 style="margin:0;">Expediente Estudiantil</h3>
        <div style="display:flex;gap:8px;">
            <?php if ($s): ?>
                <a href="index.php?route=student_record&id=<?= (int)$s['id'] ?>&edit=<?= $editMode ? '0' : '1' ?>" class="btn btn-primary">
                    <?= $editMode ? 'Ver Ficha' : 'Editar Datos / Foto' ?>
                </a>
            <?php endif; ?>
            <a href="index.php?route=estudiantes" class="btn btn-secondary">Volver</a>
        </div>
    </div>

    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>

    <?php if (!$s): ?>
        <div class="alert alert-error">Estudiante no encontrado.</div>
    <?php else: ?>
        <?php
        $nombreCompleto = trim(($s['nombres'] ?? '') . ' ' . ($s['apellidos'] ?? ''));
        $partes = preg_split('/\s+/', $nombreCompleto) ?: [];
        $iniciales = '';
        foreach (array_slice($partes, 0, 2) as $p) {
            if ($p !== '') {
                $iniciales .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
            }
        }
        if ($iniciales === '') {
            $iniciales = 'ES';
        }
        $fotoUri = $s['foto_data_uri'] ?? null;
        ?>

        <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;margin-bottom:18px;">
            <div style="width:110px;height:130px;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;background:#e2e8f0;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <?php if ($fotoUri): ?>
                    <img src="<?= htmlspecialchars($fotoUri) ?>" alt="Foto de <?= htmlspecialchars($nombreCompleto) ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <span style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.4rem;color:#1e3a8a;background:#dbeafe;"><?= htmlspecialchars($iniciales) ?></span>
                <?php endif; ?>
            </div>

            <div style="line-height:1.6;">
                <h4 style="margin:0 0 6px 0;font-size:1.15rem;"><?= htmlspecialchars($nombreCompleto) ?></h4>
                <div><strong>Cédula:</strong> <?= htmlspecialchars((string)$s['cedula']) ?> | <strong>Expediente:</strong> <?= htmlspecialchars((string)$s['codigo_expediente']) ?></div>
                <div><strong>Nivel / Carrera:</strong> <?= htmlspecialchars((string)$s['nivel_o_carrera']) ?> | <strong>Sección:</strong> <?= htmlspecialchars((string)($s['seccion_o_cohorte'] ?? '')) ?></div>
                <div><strong>Representante:</strong> <?= htmlspecialchars((string)($s['representante_nombre'] ?? '')) ?> (<?= htmlspecialchars((string)($s['representante_telefono'] ?? '')) ?>)</div>
                <div><strong>Condiciones Médicas:</strong> <?= htmlspecialchars((string)($s['condiciones_medicas'] ?? 'Ninguna')) ?></div>
            </div>
        </div>

        <?php if ($editMode): ?>
            <hr style="margin:18px 0;border:none;border-top:1px solid #e2e8f0;">
            <h4 style="margin-top:0;">Editar Datos del Estudiante</h4>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="form_action" value="update_student">

                <div class="grid-3">
                    <div class="form-group">
                        <label>Cédula</label>
                        <input type="text" name="cedula" class="form-control" value="<?= htmlspecialchars((string)$s['cedula']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Nombres</label>
                        <input type="text" name="nombres" class="form-control" value="<?= htmlspecialchars((string)$s['nombres']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Apellidos</label>
                        <input type="text" name="apellidos" class="form-control" value="<?= htmlspecialchars((string)$s['apellidos']) ?>" required>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label>Grado / Año / Carrera</label>
                        <input type="text" name="nivel_o_carrera" class="form-control" value="<?= htmlspecialchars((string)$s['nivel_o_carrera']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Sección / Cohorte</label>
                        <input type="text" name="seccion_o_cohorte" class="form-control" value="<?= htmlspecialchars((string)($s['seccion_o_cohorte'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Estado Académico</label>
                        <input type="text" name="estado_academico" class="form-control" value="<?= htmlspecialchars((string)($s['estado_academico'] ?? 'activo')) ?>">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label>Representante / Contacto</label>
                        <input type="text" name="representante_nombre" class="form-control" value="<?= htmlspecialchars((string)($s['representante_nombre'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Teléfono Representante</label>
                        <input type="text" name="representante_telefono" class="form-control" value="<?= htmlspecialchars((string)($s['representante_telefono'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Cambiar Foto del Estudiante</label>
                        <input type="file" name="foto" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="form-group">
                    <label>Condiciones Médicas</label>
                    <input type="text" name="condiciones_medicas" class="form-control" value="<?= htmlspecialchars((string)($s['condiciones_medicas'] ?? '')) ?>">
                </div>

                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>