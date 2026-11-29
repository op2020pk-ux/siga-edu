<?php
// /opt/lampp/htdocs/siga-edu/modules/auth/views/register.php
?>
<div class="card" style="max-width:560px;margin:20px auto;">
    <div class="card-header">
        <h3>Crear Cuenta (Sujeta a Aprobación)</h3>
    </div>
    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="form_action" value="register">
        <div class="grid-2">
            <div class="form-group">
                <label>Cédula / Identificación</label>
                <input type="text" name="cedula" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Tipo de Vínculo</label>
                <select name="tipo_vinculo" class="form-control">
                    <?php foreach ($data['allowed_types'] as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>"><?= ucfirst(htmlspecialchars($t)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label>Nombres</label>
                <input type="text" name="nombres" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Apellidos</label>
                <input type="text" name="apellidos" class="form-control" required>
            </div>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label>Correo Electrónico</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" class="form-control">
            </div>
        </div>
        <div class="form-group">
            <label>Contraseña (mínimo 6 caracteres)</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-accent" style="width:100%;">Enviar Solicitud de Cuenta</button>
    </form>
    <p style="margin-top:14px;font-size:0.86rem;text-align:center;">
        <a href="index.php?route=login">Volver al inicio de sesión</a>
    </p>
</div>