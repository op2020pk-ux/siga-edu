<?php
// /opt/lampp/htdocs/siga-edu/modules/carnets/views/idcard_front.php
$cfg = $data['config'] ?? [];
$p = $data['portador'] ?? [];
?>
<div class="idcard">
    <div class="idcard-header">
        <img src="../<?= htmlspecialchars($cfg['logo_url'] ?? 'img_sistema/logo-institucion.png') ?>" alt="Logo">
        <div>
            <div style="font-size:0.78rem;font-weight:700;color:#1e3a8a;"><?= htmlspecialchars($cfg['nombre_institucion'] ?? 'SIGA-EDU') ?></div>
            <div style="font-size:0.65rem;color:#475569;">RIF/Cód: <?= htmlspecialchars($cfg['rif_codigo'] ?? '') ?> | Tel: <?= htmlspecialchars($cfg['telefono'] ?? '') ?></div>
        </div>
    </div>
    <div class="idcard-body">
        <img src="../<?= htmlspecialchars($p['foto_url'] ?? 'public/uploads/users_photos/default-user.png') ?>" alt="Foto" class="idcard-photo">
        <div style="font-size:0.8rem;">
            <div><strong><?= htmlspecialchars(($p['nombres'] ?? '') . ' ' . ($p['apellidos'] ?? '')) ?></strong></div>
            <div><strong>C.I.:</strong> <?= htmlspecialchars($p['cedula'] ?? '') ?></div>
            <div><strong>Condición:</strong> <span class="badge badge-success"><?= strtoupper(htmlspecialchars($p['tipo_vinculo'] ?? '')) ?></span></div>
            <div style="font-size:0.68rem;color:#475569;margin-top:2px;"><?= htmlspecialchars($cfg['direccion'] ?? '') ?></div>
        </div>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:0.68rem;color:#475569;">Válido: <?= date('Y') ?></span>
        <?= QrCodeService::renderBlock($data['codigo_carnet'] ?? '', 'ID') ?>
    </div>
</div>