<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/lapsos_cortes.php
$rutaActual = (string)($data['current_route'] ?? 'lapsos_cortes');
$lapsoMessage = $data['lapsoMessage'] ?? null;
$lapsoError = $data['lapsoError'] ?? null;
$lapsosList = $data['lapsos'] ?? [];
?>
<div class="card">
    <div class="card-header">
        <h3 style="margin:0;">Lapsos / Cortes Académicos</h3>
    </div>

    <?php if (!empty($lapsoMessage)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($lapsoMessage) ?></div>
    <?php endif; ?>
    <?php if (!empty($lapsoError)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($lapsoError) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" style="margin-bottom:18px;">
        <input type="hidden" name="lapso_action" value="create_lapso">

        <div class="grid-3">
            <div class="form-group">
                <label>Nombre del Lapso / Corte</label>
                <input type="text" name="lapso_nombre" class="form-control" placeholder="Ej. 1er Lapso / Corte I" required>
            </div>
            <div class="form-group">
                <label>Orden</label>
                <input type="number" name="lapso_orden" class="form-control" min="1" value="<?= count($lapsosList) + 1 ?>">
            </div>
            <div class="form-group">
                <label>Ponderación % (Opcional)</label>
                <input type="number" step="0.01" name="lapso_ponderacion" class="form-control" placeholder="Ej. 25 o 33.33">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Agregar Lapso / Corte</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Orden</th>
                    <th>Nombre del Lapso / Corte</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lapsosList)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center;">Aún no hay lapsos o cortes registrados. Agrega uno arriba para habilitarlo en la carga de notas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lapsosList as $l): ?>
                        <tr>
                            <td><?= (int)($l['id'] ?? 0) ?></td>
                            <td><?= htmlspecialchars((string)($l['orden'] ?? '1')) ?></td>
                            <td><strong><?= htmlspecialchars((string)($l['nombre'] ?? '')) ?></strong></td>
                            <td>
                                <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" style="display:inline;" onsubmit="return confirm('¿Eliminar este lapso o corte?');">
                                    <input type="hidden" name="lapso_action" value="delete_lapso">
                                    <input type="hidden" name="lapso_id" value="<?= (int)($l['id'] ?? 0) ?>">
                                    <button type="submit" class="btn btn-secondary" style="padding:4px 9px;font-size:0.78rem;">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>