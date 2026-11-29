<?php
// /opt/lampp/htdocs/siga-edu/modules/roles/views/role_permissions.php
?>
<div class="card">
    <div class="card-header">
        <h3>Matriz de Permisos por Rol</h3>
        <form method="get">
            <input type="hidden" name="route" value="role_permissions">
            <select name="rol_id" class="form-control" onchange="this.form.submit()">
                <?php foreach ($data['roles'] as $r): ?>
                    <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === (int)$data['role_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['nombre_rol']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="form_action" value="save_perms">
        <input type="hidden" name="rol_id" value="<?= (int)$data['role_id'] ?>">
        <div class="grid-3">
            <?php foreach ($data['permisos'] as $p): ?>
                <label style="display:flex;gap:8px;align-items:center;padding:8px;border:1px solid #e2e8f0;border-radius:6px;">
                    <input type="checkbox" name="permisos[]" value="<?= (int)$p['id'] ?>" <?= in_array((int)$p['id'], $data['assigned'], true) ? 'checked' : '' ?>>
                    <span><strong><?= htmlspecialchars($p['codigo_permiso']) ?></strong><br><small><?= htmlspecialchars($p['modulo'] . ' - ' . $p['accion']) ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:16px;">Guardar Permisos</button>
    </form>
</div>