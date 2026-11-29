<?php
// /opt/lampp/htdocs/siga-edu/modules/auth/views/pending_approvals.php
?>
<div class="card">
    <div class="card-header">
        <h3>Cuentas Pendientes de Aprobación</h3>
    </div>
    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Cédula</th><th>Nombre Completo</th><th>Correo</th><th>Vínculo</th><th>Rol y Acción</th><th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data['pending'])): ?>
                    <tr><td colspan="6">No hay solicitudes pendientes.</td></tr>
                <?php else: ?>
                    <?php foreach ($data['pending'] as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['cedula']) ?></td>
                            <td><?= htmlspecialchars($u['nombres'] . ' ' . $u['apellidos']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge badge-warning"><?= htmlspecialchars($u['tipo_vinculo']) ?></span></td>
                            <td>
                                <form method="post" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                    <input type="hidden" name="usuario_id" value="<?= (int)$u['id'] ?>">
                                    <select name="rol_id" class="form-control" style="width:auto;">
                                        <?php foreach ($data['roles'] as $r): ?>
                                            <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['nombre_rol']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="decision" value="aprobar" class="btn btn-success">Activar</button>
                                    <button type="submit" name="decision" value="rechazar" class="btn btn-danger">Rechazar</button>
                                </form>
                            </td>
                            <td><?= htmlspecialchars($u['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>