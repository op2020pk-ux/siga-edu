<?php
// /opt/lampp/htdocs/siga-edu/modules/constancias/views/certificate_request.php
?>
<div class="card">
    <div class="card-header"><h3>Generar Constancia de Estudio</h3></div>
    <form method="post" action="index.php?route=certificate_print">
        <div class="grid-2">
            <div class="form-group">
                <label>Estudiante</label>
                <select name="estudiante_id" class="form-control" required>
                    <?php foreach ($data['students'] as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['cedula'] . ' - ' . $s['apellidos'] . ', ' . $s['nombres']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Periodo Lectivo</label>
                <select name="periodo_id" class="form-control">
                    <?php foreach ($data['periodos'] as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="grid-2">
            <div class="form-group"><label>Dirigida a</label><input type="text" name="dirigida_a" class="form-control" value="A quien pueda interesar"></div>
            <div class="form-group"><label>Motivo de la Solicitud</label><input type="text" name="motivo_solicitud" class="form-control" value="trámites legales y administrativos"></div>
        </div>
        <button type="submit" class="btn btn-primary">Generar Constancia</button>
    </form>
</div>