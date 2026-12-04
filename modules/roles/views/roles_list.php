<?php
// /opt/lampp/htdocs/siga-edu/modules/roles/views/roles_list.php
?>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3>Roles del Sistema</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Rol</th><th>Nivel</th><th>Descripción</th><th>Permisos</th></tr></thead>
                <tbody>
                    <?php foreach ($data['roles'] as $r): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['nombre_rol']) ?></strong></td>
                            <td><?= (int)$r['nivel_acceso'] ?></td>
                            <td><?= htmlspecialchars($r['descripcion']) ?></td>
                            <td><a class="btn btn-accent" href="index.php?route=role_permissions&rol_id=<?= (int)$r['id'] ?>">Configurar</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3>Nuevo Rol</h3></div>
        <?php if (!empty($data['message'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="form_action" value="create_role">
            <div class="form-group">
                <label>Nombre del Rol</label>
                <input type="text" name="nombre_rol" class="form-control" required placeholder="Ej. Coordinador de Pasantías">
            </div>
            <div class="form-group">
                <label>Nivel de Acceso (1 - 99)</label>
                <input type="number" name="nivel_acceso" class="form-control" value="50" min="1" max="99">
            </div>
            <div class="form-group">
                <label>Descripción</label>
                <input type="text" name="descripcion" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Guardar Rol</button>
        </form>
    </div>
</div>