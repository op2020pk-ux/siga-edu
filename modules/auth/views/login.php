<?php
// /opt/lampp/htdocs/siga-edu/modules/auth/views/login.php
$bgImg = !empty($data['portada_img']) ? '../' . $data['portada_img'] : '';
?>
<div class="login-pantalla" style="<?= $bgImg ? "background-image:url('" . htmlspecialchars($bgImg) . "');" : '' ?>">
    <div class="card login-caja-derecha">
        <div class="card-header">
            <h3>Acceso al Sistema SIGA-EDU</h3>
        </div>
        <?php if (!empty($data['error'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="form_action" value="login">
            <div class="form-group">
                <label>Cédula o Correo Electrónico</label>
                <input type="text" name="login" class="form-control" required placeholder="Ej. V-10000001 o admin@siga-edu.local">
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Iniciar Sesión</button>
        </form>
        <p style="margin-top:14px;font-size:0.86rem;text-align:center;">
            ¿No tienes cuenta? <a href="index.php?route=register">Solicitar creación de cuenta</a>
        </p>
    </div>
</div>

<style>
.login-pantalla {
    position: fixed;
    top: 56px;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    height: calc(100vh - 56px);
    background-size: 100% 100%;
    background-position: center center;
    background-repeat: no-repeat;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 24px 28px;
    overflow: hidden;
    z-index: 20;
}

.login-caja-derecha {
    max-width: 440px;
    width: 100%;
    margin: 0;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(4px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
}

@media (max-width: 768px) {
    .login-pantalla {
        justify-content: center;
        padding: 16px;
        background-size: cover;
    }
}
</style>