<?php
// /opt/lampp/htdocs/siga-edu/modules/personal/views/staff_index.php
?>
<div class="card">
    <div class="card-header">
        <h3>Registro del Personal Institucional</h3>
        <a href="index.php?route=staff_form" class="btn btn-primary">+ Nuevo Personal / Pasantía / Suplencia</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Código</th><th>Cédula</th><th>Nombre Completo</th><th>Tipo / Vínculo</th><th>Cargo / Área</th><th>Rol</th><th>Perfil</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['staff'] as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['codigo_empleado']) ?></td>
                        <td><?= htmlspecialchars($s['cedula']) ?></td>
                        <td><?= htmlspecialchars($s['nombres'] . ' ' . $s['apellidos']) ?></td>
                        <td><span class="badge badge-success"><?= htmlspecialchars($s['tipo_personal']) ?></span></td>
                        <td><?= htmlspecialchars($s['cargo'] . ' / ' . $s['departamento_area']) ?></td>
                        <td><?= htmlspecialchars($s['nombre_rol'] ?? 'Sin rol') ?></td>
                        <td><a class="btn btn-accent" href="index.php?route=staff_profile&id=<?= (int)$s['id'] ?>">Ver Ficha</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>