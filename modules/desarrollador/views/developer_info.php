<?php
// /opt/lampp/htdocs/siga-edu/modules/desarrollador/views/developer_info.php
$d = $data['developer'] ?? [];
$canEdit = !empty($data['can_edit']);
$fotoSrc = !empty($d['foto_url']) ? '../' . ltrim($d['foto_url'], '/') : '';
$telLimpio = preg_replace('/[^0-9]/', '', (string)($d['whatsapp_o_tel'] ?? ''));
?>
<div class="card">
    <div class="card-header">
        <h3>Información del Desarrollador y Arquitectura del Sistema</h3>
    </div>

    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>

    <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start;margin-bottom:20px;">
        <div style="flex:0 0 220px;text-align:center;">
            <?php if ($fotoSrc): ?>
                <img src="<?= htmlspecialchars($fotoSrc) ?>" alt="Foto de <?= htmlspecialchars($d['autor'] ?? 'Desarrollador') ?>" style="width:210px;height:210px;object-fit:cover;border-radius:14px;border:3px solid #1e3a8a;box-shadow:0 8px 20px rgba(15,23,42,0.15);">
            <?php endif; ?>
            <div style="margin-top:10px;font-weight:700;color:#0f172a;"><?= htmlspecialchars($d['autor'] ?? '') ?></div>
            <small style="color:#475569;display:block;"><?= htmlspecialchars($d['ubicacion'] ?? '') ?></small>
        </div>

        <div style="flex:1;min-width:280px;">
            <h4 style="margin-top:0;margin-bottom:6px;font-size:1.25rem;color:#1e3a8a;"><?= htmlspecialchars($d['autor'] ?? '') ?></h4>
            <p style="margin-top:0;color:#334155;font-weight:600;"><?= htmlspecialchars($d['rol_titulo'] ?? '') ?></p>
            <p style="line-height:1.6;color:#1e293b;"><?= nl2br(htmlspecialchars($d['biografia'] ?? '')) ?></p>

            <div style="margin-top:14px;padding:12px 14px;background:#f8fafc;border-left:4px solid #1e3a8a;border-radius:6px;">
                <strong>Tecnologías y Especialidades:</strong><br>
                <span><?= htmlspecialchars($d['especialidades'] ?? '') ?></span>
            </div>

            <div style="margin-top:16px;display:flex;flex-wrap:wrap;gap:10px;">
                <?php if (!empty($d['correo'])): ?>
                    <a href="mailto:<?= htmlspecialchars($d['correo']) ?>" class="btn btn-primary">Enviar Correo (<?= htmlspecialchars($d['correo']) ?>)</a>
                <?php endif; ?>
                <?php if (!empty($d['github'])): ?>
                    <a href="<?= htmlspecialchars($d['github']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-accent">Ver GitHub</a>
                <?php endif; ?>
                <?php if ($telLimpio !== ''): ?>
                    <a href="https://wa.me/<?= htmlspecialchars($telLimpio) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Contactar por WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr><th>Sistema</th><td><?= htmlspecialchars($d['sistema'] ?? '') ?></td></tr>
                <tr><th>Versión</th><td><?= htmlspecialchars($d['version'] ?? '') ?></td></tr>
                <tr><th>Desarrollador / Autor</th><td><?= htmlspecialchars($d['autor'] ?? '') ?></td></tr>
                <tr><th>Ubicación</th><td><?= htmlspecialchars($d['ubicacion'] ?? '') ?></td></tr>
                <tr><th>Correo de Contacto</th><td><?= htmlspecialchars($d['correo'] ?? '') ?></td></tr>
                <tr><th>Repositorio / Perfil</th><td><?= htmlspecialchars($d['github'] ?? '') ?></td></tr>
                <?php if (!empty($d['whatsapp_o_tel'])): ?>
                    <tr><th>Teléfono / WhatsApp</th><td><?= htmlspecialchars($d['whatsapp_o_tel']) ?></td></tr>
                <?php endif; ?>
                <tr><th>Stack Tecnológico</th><td><?= htmlspecialchars($d['stack'] ?? '') ?></td></tr>
                <tr><th>Arquitectura</th><td><?= htmlspecialchars($d['arquitectura'] ?? '') ?></td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php if (!$canEdit): ?>
<div class="card">
    <div class="card-header">
        <h3>Acceso Restringido del Desarrollador</h3>
    </div>
    <p style="margin-top:0;color:#475569;">El panel para actualizar foto, biografía y datos de contacto está oculto por seguridad. Ingresa tu clave para mostrarlo.</p>
    <form method="post" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
        <input type="hidden" name="form_action" value="unlock_dev_edit">
        <input type="password" name="dev_pin" class="form-control" style="max-width:240px;" placeholder="Clave de desarrollador" required>
        <button type="submit" class="btn btn-primary">Desbloquear Edición</button>
    </form>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <h3 style="margin:0;">Actualizar Foto, Biografía y Datos de Contacto</h3>
        <form method="post" style="margin:0;">
            <input type="hidden" name="form_action" value="lock_dev_edit">
            <button type="submit" class="btn btn-secondary">Ocultar y Bloquear Panel</button>
        </form>
    </div>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form_action" value="save_dev_profile">

        <div class="grid-2">
            <div class="form-group">
                <label>Nombre del Desarrollador</label>
                <input type="text" name="nombre_mostrado" class="form-control" value="<?= htmlspecialchars($d['autor'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Título o Perfil Profesional</label>
                <input type="text" name="rol_titulo" class="form-control" value="<?= htmlspecialchars($d['rol_titulo'] ?? '') ?>" required>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Ubicación</label>
                <input type="text" name="ubicacion" class="form-control" value="<?= htmlspecialchars($d['ubicacion'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Correo Electrónico de Contacto</label>
                <input type="email" name="correo" class="form-control" value="<?= htmlspecialchars($d['correo'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Teléfono / WhatsApp (opcional, ej. +584120000000)</label>
                <input type="text" name="whatsapp_o_tel" class="form-control" value="<?= htmlspecialchars($d['whatsapp_o_tel'] ?? '') ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label>Enlace de GitHub / Portafolio</label>
                <input type="url" name="github" class="form-control" value="<?= htmlspecialchars($d['github'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Subir Nueva Imagen / Foto del Desarrollador</label>
                <input type="file" name="foto_desarrollador" class="form-control" accept="image/*">
            </div>
        </div>

        <div class="form-group">
            <label>Especialidades y Lenguajes</label>
            <input type="text" name="especialidades" class="form-control" value="<?= htmlspecialchars($d['especialidades'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label>Sobre Mí / Biografía</label>
            <textarea name="biografia" rows="3" class="form-control"><?= htmlspecialchars($d['biografia'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Guardar Información del Desarrollador</button>
    </form>
</div>
<?php endif; ?>