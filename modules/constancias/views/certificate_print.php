<?php
// /opt/lampp/htdocs/siga-edu/modules/constancias/views/certificate_print.php
$cfg = $data['config'] ?? [];
$st = $data['student'] ?? [];
?>
<div class="no-print" style="margin-bottom:14px;display:flex;gap:10px;">
    <button onclick="window.print()" class="btn btn-primary">Imprimir / Guardar PDF</button>
    <a href="index.php?route=certificate_request" class="btn btn-secondary">Nueva Constancia</a>
</div>
<div class="doc-sheet">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #1e3a8a;padding-bottom:12px;">
        <div>
            <h3><?= htmlspecialchars($cfg['nombre_institucion'] ?? 'Institución') ?></h3>
            <small>RIF/Código: <?= htmlspecialchars($cfg['rif_codigo'] ?? '') ?></small>
        </div>
        <?= QrCodeService::renderBlock($data['codigo_verificacion'] ?? '', 'Constancia') ?>
    </div>
    <h4 style="text-align:center;margin:24px 0;letter-spacing:1px;">CONSTANCIA DE ESTUDIO</h4>
    <p><strong><?= htmlspecialchars($data['dirigida_a'] ?? 'A quien pueda interesar') ?>:</strong></p>
    <p style="margin-top:16px;text-align:justify;">
        Quien suscribe, por medio de la presente hace constar que el(la) ciudadano(a)
        <strong><?= htmlspecialchars(($st['nombres'] ?? '') . ' ' . ($st['apellidos'] ?? '')) ?></strong>,
        portador(a) de la cédula de identidad Nro. <strong><?= htmlspecialchars($st['cedula'] ?? '') ?></strong>,
        se encuentra inscrito(a) y activo(a) como estudiante regular en <strong><?= htmlspecialchars($st['nivel_o_carrera'] ?? '') ?></strong>
        (Sección/Cohorte: <strong><?= htmlspecialchars($st['seccion_o_cohorte'] ?? '') ?></strong>)
        durante el <strong><?= htmlspecialchars($data['periodo']['nombre'] ?? 'Periodo Lectivo Vigente') ?></strong>.
    </p>
    <p style="margin-top:14px;">
        Constancia que se expide a solicitud de la parte interesada a los fines de <strong><?= htmlspecialchars($data['motivo'] ?? '') ?></strong>,
        a los <?= date('d') ?> días del mes de <?= date('m/Y') ?>.
    </p>
    <div style="margin-top:54px;text-align:center;">
        ______________________________<br>
        <strong><?= htmlspecialchars($cfg['cargo_autoridad'] ?? 'Control de Estudios') ?></strong><br>
        <small><?= htmlspecialchars($cfg['nombre_institucion'] ?? '') ?></small>
    </div>
</div>