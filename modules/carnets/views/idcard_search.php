<?php
// /opt/lampp/htdocs/siga-edu/modules/carnets/views/idcard_search.php
$holders = $data['holders'] ?? [];
$selected = $data['selected'] ?? null;
$config = $data['config'] ?? [];
$fotoCarnet = $selected['foto_src'] ?? null;
$nombreCompleto = trim(($selected['nombres'] ?? '') . ' ' . ($selected['apellidos'] ?? ''));
$rolNombre = strtolower((string)($selected['nombre_rol'] ?? 'usuario'));
$codigoCarnet = 'CRN-' . strtoupper(substr(md5((string)($selected['cedula'] ?? $nombreCompleto)), 0, 10));
$logoInst = !empty($config['logo_url']) ? '../' . ltrim((string)$config['logo_url'], '/') : '';

$partesNombre = preg_split('/\s+/', trim($nombreCompleto)) ?: [];
$iniciales = '';
foreach (array_slice($partesNombre, 0, 2) as $parte) {
    if ($parte !== '') {
        $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1, 'UTF-8'), 'UTF-8');
    }
}
if ($iniciales === '') {
    $iniciales = 'US';
}
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <h3 style="margin:0;">Generador de Carnet Institucional (Frente y Reverso)</h3>
        <button type="button" class="btn btn-primary" onclick="window.print();">Imprimir Carnet</button>
    </div>

    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error">Detalle técnico: <?= htmlspecialchars((string)$data['error']) ?></div>
    <?php endif; ?>

    <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px;">
        <input type="hidden" name="route" value="idcard_search">
        <input type="text" name="q" class="form-control" style="max-width:340px;" value="<?= htmlspecialchars($data['query'] ?? '') ?>" placeholder="Escribe cédula o nombre completo...">
        <button type="submit" class="btn btn-primary">Buscar Portador</button>
    </form>

    <?php if (!empty($holders)): ?>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px;">
            <?php foreach ($holders as $h): ?>
                <?php $isSel = $selected && ((int)$h['id'] === (int)$selected['id']); ?>
                <a href="index.php?route=idcard_search&q=<?= urlencode((string)$h['cedula']) ?>"
                   class="btn <?= $isSel ? 'btn-primary' : 'btn-secondary' ?>"
                   style="font-size:0.84rem;padding:7px 12px;">
                    <?= htmlspecialchars((string)$h['cedula']) ?> - <?= htmlspecialchars(trim($h['nombres'] . ' ' . $h['apellidos'])) ?> (<?= htmlspecialchars(strtolower((string)($h['nombre_rol'] ?? 'usuario'))) ?>)
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($selected): ?>
        <div style="display:flex;flex-wrap:wrap;gap:22px;justify-content:center;align-items:stretch;padding:12px 0;">
            <!-- FRENTE DEL CARNET -->
            <div style="width:360px;min-height:225px;border:2px solid #1e3a8a;border-radius:12px;padding:14px;background:#ffffff;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 6px 18px rgba(15,23,42,0.1);">
                <div style="display:flex;gap:10px;align-items:center;border-bottom:1px solid #cbd5e1;padding-bottom:8px;">
                    <?php if ($logoInst): ?>
                        <img src="<?= htmlspecialchars($logoInst) ?>" alt="Logo" style="width:38px;height:38px;object-fit:contain;border-radius:6px;" onerror="this.style.display='none';">
                    <?php endif; ?>
                    <div style="line-height:1.2;">
                        <div style="font-weight:700;font-size:0.92rem;color:#0f172a;"><?= htmlspecialchars((string)($config['nombre_institucion'] ?? 'SIGA-EDU')) ?></div>
                        <small style="color:#475569;">
                            RIF/Cód: <?= htmlspecialchars((string)($config['rif_codigo'] ?? '')) ?>
                            <?php if (!empty($config['telefono'])): ?> | Tel: <?= htmlspecialchars((string)$config['telefono']) ?><?php endif; ?>
                        </small>
                    </div>
                </div>

                <div style="display:flex;gap:12px;align-items:center;margin:10px 0;">
                    <div style="width:76px;height:92px;border:1px solid #94a3b8;border-radius:8px;overflow:hidden;background:#e2e8f0;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <?php if ($fotoCarnet): ?>
                            <img src="<?= htmlspecialchars($fotoCarnet) ?>" alt="Foto de <?= htmlspecialchars($nombreCompleto) ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                            <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;font-weight:700;font-size:1.15rem;color:#1e3a8a;background:#dbeafe;"><?= htmlspecialchars($iniciales) ?></span>
                        <?php else: ?>
                            <span style="display:flex;width:100%;height:100%;align-items:center;justify-content:center;font-weight:700;font-size:1.15rem;color:#1e3a8a;background:#dbeafe;"><?= htmlspecialchars($iniciales) ?></span>
                        <?php endif; ?>
                    </div>

                    <div style="font-size:0.86rem;line-height:1.45;color:#0f172a;min-width:0;">
                        <div style="font-weight:700;font-size:0.96rem;"><?= htmlspecialchars($nombreCompleto) ?></div>
                        <div><strong>C.I.:</strong> <?= htmlspecialchars((string)$selected['cedula']) ?></div>
                        <div style="margin:3px 0;">
                            <strong>Condición:</strong>
                            <span style="background:#dcfce7;color:#166534;padding:2px 7px;border-radius:6px;font-size:0.74rem;font-weight:700;text-transform:uppercase;">
                                <?= htmlspecialchars($rolNombre) ?>
                            </span>
                        </div>
                        <small style="color:#475569;display:block;"><?= htmlspecialchars((string)($config['direccion'] ?? '')) ?></small>
                    </div>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.75rem;color:#334155;">
                    <span>Válido: <?= date('Y') ?></span>
                    <span style="background:#0f172a;color:#ffffff;padding:3px 8px;border-radius:4px;font-weight:700;letter-spacing:0.4px;">
                        ID: <?= htmlspecialchars($codigoCarnet) ?>
                    </span>
                </div>
            </div>

            <!-- REVERSO DEL CARNET -->
            <div style="width:360px;min-height:225px;border:2px solid #1e3a8a;border-radius:12px;padding:14px;background:#ffffff;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 6px 18px rgba(15,23,42,0.1);">
                <div style="border-bottom:1px solid #cbd5e1;padding-bottom:6px;">
                    <div style="font-weight:700;font-size:0.86rem;color:#0f172a;">INFORMACIÓN Y NORMAS INSTITUCIONALES</div>
                    <small style="color:#475569;"><?= htmlspecialchars((string)($config['nombre_institucion'] ?? 'SIGA-EDU')) ?></small>
                </div>

                <div style="border:1px dashed #94a3b8;border-radius:8px;padding:10px;font-size:0.8rem;line-height:1.45;color:#1e293b;margin:8px 0;">
                    <?= nl2br(htmlspecialchars((string)($config['nota_reverso_carnet'] ?? 'Este carnet es personal e intransferible y acredita al portador dentro de la institución.'))) ?>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:flex-end;font-size:0.75rem;color:#334155;gap:8px;">
                    <div>
                        <?php if (!empty($config['telefono'])): ?>
                            Contacto: <?= htmlspecialchars((string)$config['telefono']) ?>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;font-weight:600;">
                        <?= htmlspecialchars((string)($config['cargo_autoridad'] ?? 'Dirección Académica / Control de Estudios')) ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-error">No se encontraron portadores para el criterio indicado.</div>
    <?php endif; ?>
</div>