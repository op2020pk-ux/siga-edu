<?php
// /opt/lampp/htdocs/siga-edu/modules/personal/views/staff_form.php
?>
<div class="card">
    <div class="card-header"><h3>Registrar Personal (Docente, Administrativo, Obrero, Pasante, Suplente)</h3></div>
    <?php if (!empty($data['message'])): ?><div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div><?php endif; ?>
    <?php if (!empty($data['error'])): ?><div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="form_action" value="save_staff">
        <div class="grid-3">
            <div class="form-group"><label>Cédula</label><input type="text" name="cedula" class="form-control" required></div>
            <div class="form-group"><label>Nombres</label><input type="text" name="nombres" class="form-control" required></div>
            <div class="form-group"><label>Apellidos</label><input type="text" name="apellidos" class="form-control" required></div>
        </div>
        <div class="grid-3">
            <div class="form-group">
                <label>Tipo de Personal / Servicio</label>
                <select name="tipo_personal" class="form-control">
                    <option value="docente">Docente</option>
                    <option value="administrativo">Administrativo</option>
                    <option value="obrero">Obrero</option>
                    <option value="pasante">Pasante</option>
                    <option value="suplente">Suplente</option>
                </select>
            </div>
            <div class="form-group"><label>Código de Empleado / Servicio</label><input type="text" name="codigo_empleado" class="form-control" required></div>
            <div class="form-group">
                <label>Rol en el Sistema</label>
                <select name="rol_id" class="form-control">
                    <?php foreach ($data['roles'] as $r): ?>
                        <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['nombre_rol']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="grid-3">
            <div class="form-group"><label>Cargo</label><input type="text" name="cargo" class="form-control"></div>
            <div class="form-group"><label>Departamento / Área</label><input type="text" name="departamento_area" class="form-control"></div>
            <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" class="form-control"></div>
        </div>
        <div class="grid-3">
            <div class="form-group"><label>Correo Electrónico</label><input type="email" name="email" class="form-control"></div>
            <div class="form-group"><label>Fecha de Ingreso</label><input type="date" name="fecha_ingreso" class="form-control" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group"><label>Fecha Fin (Pasantía / Suplencia)</label><input type="date" name="fecha_fin_servicio" class="form-control"></div>
        </div>
        <div class="grid-2">
            <div class="form-group"><label>Foto para Carnet / Expediente</label><input type="file" name="foto" class="form-control" accept="image/*"></div>
            <div class="form-group"><label>Observaciones</label><input type="text" name="observaciones" class="form-control"></div>
        </div>
        <button type="submit" class="btn btn-primary">Guardar Personal</button>
        <a href="index.php?route=staff" class="btn btn-secondary">Volver</a>
    </form>
</div>