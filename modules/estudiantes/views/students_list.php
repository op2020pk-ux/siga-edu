<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/views/students_list.php
$nextExpediente = $data['next_expediente'] ?? ('EXP-' . date('Y') . '-0001');
$fechaHoy = date('Y-m-d');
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
    <form method="post" enctype="multipart/form-data" id="formRegistrarEstudiante">
        <input type="hidden" name="form_action" value="create_student">

        <div class="grid-3">
            <div class="form-group">
                <label>Cédula</label>
                <input type="text" id="reg_cedula" name="cedula" class="form-control" placeholder="Ej: 35.002.406" required oninput="actualizarVistaPreviaEstudiante()">
            </div>
            <div class="form-group">
                <label>Nombres</label>
                <input type="text" id="reg_nombres" name="nombres" class="form-control" placeholder="Ej: Jorleysmar Adeliannys" required oninput="actualizarVistaPreviaEstudiante()">
            </div>
            <div class="form-group">
                <label>Apellidos</label>
                <input type="text" id="reg_apellidos" name="apellidos" class="form-control" placeholder="Ej: Figueroa Bravo" required oninput="actualizarVistaPreviaEstudiante()">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Código Único (Automático)</label>
                <input type="text" id="reg_codigo_unico" class="form-control" value="—" readonly style="background:#f1f5f9;font-weight:700;color:#1e3a8a;">
            </div>
            <div class="form-group">
                <label>Código de Expediente (Automático)</label>
                <input type="text" name="codigo_expediente" class="form-control" value="<?= htmlspecialchars($nextExpediente) ?>" readonly style="background:#f1f5f9;font-weight:600;color:#0f172a;">
            </div>
            <div class="form-group">
                <label>Fecha de Nacimiento</label>
                <input type="date" id="reg_fecha_nac" name="fecha_nacimiento" class="form-control" onchange="actualizarVistaPreviaEstudiante()">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Edad / Género</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="text" id="reg_edad_preview" class="form-control" value="— años" readonly style="max-width:95px;background:#f1f5f9;text-align:center;">
                    <select id="reg_genero" name="genero" class="form-control" onchange="actualizarVistaPreviaEstudiante()">
                        <option value="">— Género —</option>
                        <option value="MASCULINO">MASCULINO</option>
                        <option value="FEMENINA">FEMENINA</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Fecha de Ingreso</label>
                <input type="date" name="fecha_ingreso" class="form-control" value="<?= htmlspecialchars($fechaHoy) ?>">
            </div>
            <div class="form-group">
                <label>Año Académico</label>
                <input type="text" name="anio_escolar" class="form-control" placeholder="Ej: 2026 - 2027">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Grado / Año / Carrera</label>
                <input type="text" name="nivel_o_carrera" class="form-control" placeholder="Ej: 2do Año" required>
            </div>
            <div class="form-group">
                <label>Mención</label>
                <input type="text" name="mencion" class="form-control" placeholder="Ej: Ciencias / Informática">
            </div>
            <div class="form-group">
                <label>Sección / Cohorte</label>
                <input type="text" name="seccion_o_cohorte" class="form-control" placeholder="Ej: A">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Representante / Contacto</label>
                <input type="text" name="representante_nombre" class="form-control" placeholder="Ej: Elimar Figueroa">
            </div>
            <div class="form-group">
                <label>Teléfono Representante</label>
                <input type="text" name="representante_telefono" class="form-control" placeholder="Ej: 0412-646-99-39">
            </div>
            <div class="form-group">
                <label>Foto del Estudiante</label>
                <input type="file" name="foto" class="form-control" accept="image/*">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group" style="grid-column: span 2;">
                <label>Dirección</label>
                <input type="text" name="direccion" class="form-control" placeholder="Dirección de habitación actual">
            </div>
            <div class="form-group">
                <label>Observación</label>
                <input type="text" name="observacion" class="form-control" placeholder="Observaciones médicas o académicas">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Registrar Estudiante</button>
    </form>
</div>

<script>
function calcularCodigoUnicoJs(cedula, nombres, apellidos) {
    const digits = (cedula || '').replace(/\D+/g, '');
    if (!digits && !(nombres || '').trim() && !(apellidos || '').trim()) {
        return '—';
    }
    const prim2 = digits.slice(0, 2).padStart(2, '0');
    const ult2 = digits.length >= 2 ? digits.slice(-2) : digits.padStart(2, '0');
    const palabras = ((nombres || '') + ' ' + (apellidos || '')).trim().split(/\s+/).filter(Boolean);
    const iniciales = palabras.map(p => p.charAt(0).toUpperCase()).join('');
    return prim2 + iniciales + ult2;
}

function calcularEdadJs(fechaStr) {
    if (!fechaStr) return '— años';
    const partes = fechaStr.split('-');
    if (partes.length !== 3) return '— años';
    const anio = parseInt(partes[0], 10);
    const mes = parseInt(partes[1], 10) - 1;
    const dia = parseInt(partes[2], 10);
    const nac = new Date(anio, mes, dia);
    const hoy = new Date();
    if (isNaN(nac.getTime()) || nac > hoy) return '— años';
    let edad = hoy.getFullYear() - nac.getFullYear();
    const m = hoy.getMonth() - nac.getMonth();
    if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) {
        edad--;
    }
    return (edad >= 0 ? edad : '—') + ' años';
}

function actualizarVistaPreviaEstudiante() {
    const ced = document.getElementById('reg_cedula')?.value || '';
    const nom = document.getElementById('reg_nombres')?.value || '';
    const ape = document.getElementById('reg_apellidos')?.value || '';
    const fnac = document.getElementById('reg_fecha_nac')?.value || '';

    const codEl = document.getElementById('reg_codigo_unico');
    const edadEl = document.getElementById('reg_edad_preview');

    if (codEl) {
        codEl.value = calcularCodigoUnicoJs(ced, nom, ape);
    }
    if (edadEl) {
        edadEl.value = calcularEdadJs(fnac);
    }
}
</script>