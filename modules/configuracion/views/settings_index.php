<?php
// /opt/lampp/htdocs/siga-edu/modules/configuracion/views/settings_index.php
$c = $data['config'] ?? [];
$portada = $data['portada'] ?? ['enabled' => false, 'image_url' => ''];
?>
<div class="card">
    <div class="card-header"><h3>Configuración General del Sistema e Institución</h3></div>
    <?php if (!empty($data['message'])): ?><div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form_action" value="save_settings">
        <input type="hidden" name="logo_actual" value="<?= htmlspecialchars($c['logo_url'] ?? 'img_sistema/logo-institucion.png') ?>">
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
            <div class="form-group"><label>Logo de la Institución</label><input type="file" name="logo" class="form-control" accept="image/*"></div>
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
                <?php if (!empty($portada['image_url'])): ?>
                    <button type="submit" name="quitar_portada" value="1" class="btn btn-danger">Quitar Imagen</button>
                <?php endif; ?>
            </div>
            <div style="margin-top:10px;display:flex;align-items:center;gap:8px;">
                <input type="checkbox" id="portada_activa" name="portada_activa" <?= !empty($portada['enabled']) ? 'checked' : '' ?>>
                <label for="portada_activa" style="margin:0;">Mostrar imagen ampliada al tamaño de pantalla justo al inicio del sistema</label>
            </div>
            <?php if (!empty($portada['image_url'])): ?>
                <div style="margin-top:12px;">
                    <small>Imagen actual guardada:</small><br>
                    <img src="../<?= htmlspecialchars($portada['image_url']) ?>" alt="Vista previa inicio" style="max-height:140px;border-radius:8px;border:1px solid #cbd5e1;margin-top:4px;">
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Guardar Configuración</button>
    </form>
</div>