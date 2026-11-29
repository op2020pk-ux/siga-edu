<?php
// /opt/lampp/htdocs/siga-edu/modules/carnets/views/idcard_back.php
$cfg = $data['config'] ?? [];
?>
<div class="idcard">
    <div class="idcard-header">
        <div>
            <div style="font-size:0.78rem;font-weight:700;color:#1e3a8a;">INFORMACIÓN Y NORMAS INSTITUCIONALES</div>
            <div style="font-size:0.65rem;color:#475569;"><?= htmlspecialchars($cfg['nombre_institucion'] ?? '') ?></div>
        </div>
    </div>
    <div class="idcard-back-note">
        <?= nl2br(htmlspecialchars($cfg['nota_reverso_carnet'] ?? 'Documento institucional.')) ?>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.7rem;color:#334155;">
        <span>Contacto: <?= htmlspecialchars($cfg['telefono'] ?? '') ?></span>
        <span><?= htmlspecialchars($cfg['cargo_autoridad'] ?? 'Autoridad') ?></span>
    </div>
</div>