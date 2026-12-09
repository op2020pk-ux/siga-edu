<?php
// /opt/lampp/htdocs/siga-edu/modules/configuracion/views/settings_index.php
$c = $data['config'] ?? [];
$portada = $data['portada'] ?? ['enabled' => false, 'image_url' => ''];
$imagenesDev = $data['imagenes_dev'] ?? [];

$logoActual = trim((string)($c['logo_url'] ?? 'img_sistema/logo-institucion.png'));
if ($logoActual === '') {
    $logoActual = 'img_sistema/logo-institucion.png';
}
$logoSrc = preg_match('#^(https?://|/|data:)#i', $logoActual)
    ? $logoActual
    : '../' . ltrim($logoActual, '/');

$portadaActual = trim((string)($portada['image_url'] ?? ''));
$portadaSrc = $portadaActual !== ''
    ? (preg_match('#^(https?://|/|data:)#i', $portadaActual) ? $portadaActual : '../' . ltrim($portadaActual, '/'))
    : '';
?>
<div class="card">
    <div class="card-header"><h3>Configuración General del Sistema e Institución</h3></div>
    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form_action" value="save_settings">
        <input type="hidden" name="logo_actual" value="<?= htmlspecialchars($logoActual) ?>">
        <div class="grid-2">
            <div class="form-group"><label>Nombre de la Institución</label><input type="text" name="nombre_institucion" class="form-control" value="<?= htmlspecialchars($c['nombre_institucion'] ?? '') ?>" required></div>
            <div class="form-group"><label>RIF / Código Institucional</label><input type="text" name="rif_codigo" class="form-control" value="<?= htmlspecialchars($c['rif_codigo'] ?? '') ?>" required></div>
        </div>
        <div class="grid-3">
            <div class="form-group">
                <label>Modo Institucional</label>
                <select name="modo_sistema" class="form-control">
                    <option value="escuela" <?= ($c['modo_sistema'] ?? '') === 'escuela' ? 'selected' : '' ?>>Escuela Básica / Liceo</option>
                    <option value="universidad" <?= ($c['modo_sistema'] ?? '') === 'universidad' ? 'selected' : '' ?>>Universidad</option>
                </select>
            </div>
            <div class="form-group">
                <label>Sector</label>
                <select name="sector" class="form-control">
                    <option value="privado" <?= ($c['sector'] ?? '') === 'privado' ? 'selected' : '' ?>>Privado</option>
                    <option value="publico" <?= ($c['sector'] ?? '') === 'publico' ? 'selected' : '' ?>>Público</option>
                </select>
            </div>
            <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($c['telefono'] ?? '') ?>"></div>
        </div>
        <div class="grid-2">
            <div class="form-group"><label>Dirección</label><input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($c['direccion'] ?? '') ?>"></div>
            <div class="form-group"><label>Cargo de Autoridad Firmante</label><input type="text" name="cargo_autoridad" class="form-control" value="<?= htmlspecialchars($c['cargo_autoridad'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>Nota en el Reverso del Carnet</label><textarea name="nota_reverso_carnet" rows="3" class="form-control"><?= htmlspecialchars($c['nota_reverso_carnet'] ?? '') ?></textarea></div>

        <div class="grid-2">
            <div class="form-group">
                <label>Logo de la Institución</label>
                <input type="file" id="logo_institucion_input" name="logo" class="form-control" accept="image/*">
                <?php if (!empty($imagenesDev)): ?>
                    <div style="margin-top:8px;">
                        <small>O elegir desde <code>img_desarrollador/</code>:</small>
                        <select id="logo_desde_dev" name="logo_desde_dev" class="form-control" style="margin-top:4px;">
                            <option value="">-- Seleccionar archivo de img_desarrollador --</option>
                            <?php foreach ($imagenesDev as $imgDev): ?>
                                <option value="<?= htmlspecialchars($imgDev) ?>"><?= htmlspecialchars($imgDev) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div style="margin-top:10px;">
                    <small id="logo_preview_label">Logo actual:</small><br>
                    <img id="logo_institucion_preview"
                         src="<?= htmlspecialchars($logoSrc) ?>"
                         alt="Vista previa Logo de la Institución"
                         style="max-height:90px;max-width:220px;object-fit:contain;border-radius:8px;border:1px solid #cbd5e1;background:#fff;padding:4px;margin-top:4px;"
                         onerror="this.style.opacity='0.35';">
                </div>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:8px;padding-top:22px;">
                <input type="checkbox" id="req_apr" name="requiere_aprobacion_registro" <?= !empty($c['requiere_aprobacion_registro']) ? 'checked' : '' ?>>
                <label for="req_apr" style="margin:0;">Exigir aprobación administrativa para nuevas cuentas</label>
            </div>
        </div>

        <hr style="margin:18px 0;border:none;border-top:1px solid #e2e8f0;">

        <div class="form-group">
            <label>Imagen de Inicio a Pantalla Completa (Se muestra al abrir el sistema)</label>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="file" id="imagen_inicio_input" name="imagen_inicio" class="form-control" style="max-width:340px;" accept="image/*">
                <button type="button" class="btn btn-accent" onclick="document.getElementById('imagen_inicio_input').click();">Agregar Imagen de Inicio</button>
                <?php if ($portadaActual !== ''): ?>
                    <button type="submit" name="quitar_portada" value="1" class="btn btn-danger">Quitar Imagen</button>
                <?php endif; ?>
            </div>
            <div style="margin-top:10px;display:flex;align-items:center;gap:8px;">
                <input type="checkbox" id="portada_activa" name="portada_activa" <?= !empty($portada['enabled']) ? 'checked' : '' ?>>
                <label for="portada_activa" style="margin:0;">Mostrar imagen ampliada al tamaño de pantalla justo al inicio del sistema</label>
            </div>
            <div id="portada_preview_box" style="margin-top:12px;<?= $portadaSrc === '' ? 'display:none;' : '' ?>">
                <small id="portada_preview_label">Imagen actual guardada:</small><br>
                <img id="imagen_inicio_preview"
                     src="<?= htmlspecialchars($portadaSrc) ?>"
                     alt="Vista previa inicio"
                     style="max-height:140px;border-radius:8px;border:1px solid #cbd5e1;margin-top:4px;">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Guardar Configuración</button>
    </form>
</div>

<script>
(function () {
    const logoInput = document.getElementById('logo_institucion_input');
    const logoDevSelect = document.getElementById('logo_desde_dev');
    const logoPreview = document.getElementById('logo_institucion_preview');
    const logoLabel = document.getElementById('logo_preview_label');

    function mostrarPreviewFile(inputEl, imgEl, labelEl, boxEl, textoBase) {
        const file = inputEl && inputEl.files && inputEl.files[0];
        if (!file || !imgEl) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            if (boxEl) boxEl.style.display = 'block';
            imgEl.style.opacity = '1';
            imgEl.src = ev.target.result;
            if (labelEl) labelEl.textContent = textoBase + ' (' + file.name + '):';
        };
        reader.readAsDataURL(file);
    }

    if (logoInput) {
        logoInput.addEventListener('change', function () {
            if (logoDevSelect) logoDevSelect.value = '';
            mostrarPreviewFile(logoInput, logoPreview, logoLabel, null, 'Vista previa seleccionada');
        });
    }

    if (logoDevSelect && logoPreview) {
        logoDevSelect.addEventListener('change', function () {
            if (!this.value) return;
            if (logoInput) logoInput.value = '';
            logoPreview.style.opacity = '1';
            logoPreview.src = '../img_desarrollador/' + encodeURIComponent(this.value);
            if (logoLabel) logoLabel.textContent = 'Seleccionado de img_desarrollador (' + this.value + '):';
        });
    }

    const inicioInput = document.getElementById('imagen_inicio_input');
    const inicioPreview = document.getElementById('imagen_inicio_preview');
    const inicioLabel = document.getElementById('portada_preview_label');
    const inicioBox = document.getElementById('portada_preview_box');

    if (inicioInput) {
        inicioInput.addEventListener('change', function () {
            mostrarPreviewFile(inicioInput, inicioPreview, inicioLabel, inicioBox, 'Vista previa portada');
        });
    }
})();
</script>