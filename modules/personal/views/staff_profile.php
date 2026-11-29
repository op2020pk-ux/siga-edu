<?php
// /opt/lampp/htdocs/siga-edu/modules/personal/views/staff_profile.php
$p = $data['person'] ?? null;
?>
<div class="card">
    <div class="card-header">
        <h3>Ficha del Personal</h3>
        <a href="index.php?route=staff" class="btn btn-secondary">Volver</a>
    </div>
    <?php if (!$p): ?>
        <div class="alert alert-error">Registro no encontrado.</div>
    <?php else: ?>
        <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;">
            <img src="../<?= htmlspecialchars($p['foto_url']) ?>" alt="Foto" style="width:110px;height:130px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;">
            <div>
                <h4><?= htmlspecialchars($p['nombres'] . ' ' . $p['apellidos']) ?></h4>
                <p><strong>Cédula:</strong> <?= htmlspecialchars($p['cedula']) ?> | <strong>Código:</strong> <?= htmlspecialchars($p['codigo_empleado']) ?></p>
                <p><strong>Tipo:</strong> <?= htmlspecialchars($p['tipo_personal']) ?> | <strong>Rol:</strong> <?= htmlspecialchars($p['nombre_rol'] ?? '') ?></p>
                <p><strong>Cargo y Área:</strong> <?= htmlspecialchars($p['cargo'] . ' - ' . $p['departamento_area']) ?></p>
                <p><strong>Ingreso:</strong> <?= htmlspecialchars($p['fecha_ingreso']) ?> | <strong>Fin servicio:</strong> <?= htmlspecialchars($p['fecha_fin_servicio'] ?? 'Indefinido') ?></p>
                <p><strong>Observaciones:</strong> <?= htmlspecialchars($p['observaciones'] ?? 'Ninguna') ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>