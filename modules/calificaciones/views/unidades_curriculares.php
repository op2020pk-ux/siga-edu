<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/unidades_curriculares.php
$rutaActual = (string)($data['current_route'] ?? 'unidades_curriculares');
$ucMessage = $data['ucMessage'] ?? null;
$ucError = $data['ucError'] ?? null;
$unidadesCurriculares = $data['unidadesCurriculares'] ?? ($data['materias'] ?? []);
$docentes = $data['docentes'] ?? [];
$docenteMap = $data['docenteMap'] ?? [];
$editingUc = $data['editingUc'] ?? null;

$pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
$editUcIdParam = (int)($_GET['edit_uc_id'] ?? 0);

// Si el controlador no pasó editingUc pero viene edit_uc_id por GET, lo buscamos aquí mismo
if (!$editingUc && $editUcIdParam > 0) {
    foreach ($unidadesCurriculares as $itemUc) {
        if ((int)($itemUc['id'] ?? 0) === $editUcIdParam) {
            $editingUc = $itemUc;
            break;
        }
    }
    if (!$editingUc && $pdo instanceof PDO) {
        try {
            $stmtUcEdit = $pdo->prepare("SELECT * FROM `unidades_curriculares` WHERE id = :id LIMIT 1");
            $stmtUcEdit->execute(['id' => $editUcIdParam]);
            $editingUc = $stmtUcEdit->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $editingUc = null;
        }
    }
}

// Respaldo por si el controlador no procesa update_uc o delete_uc
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uc_action']) && empty($ucMessage) && empty($ucError) && $pdo instanceof PDO) {
    $postUcAction = (string)$_POST['uc_action'];
    if ($postUcAction === 'update_uc') {
        $updId = (int)($_POST['uc_id'] ?? 0);
        $updCodigo = trim((string)($_POST['codigo'] ?? ''));
        $updNombre = trim((string)($_POST['nombre'] ?? ''));
        $updNivel = trim((string)($_POST['nivel_o_trayecto'] ?? ''));
        $updTurno = trim((string)($_POST['turno'] ?? 'Mañana'));
        $updEstado = trim((string)($_POST['estado'] ?? 'Activa'));
        $updDocenteRaw = trim((string)($_POST['docente_id'] ?? ''));
        $updDocenteId = ($updDocenteRaw !== '' && ctype_digit($updDocenteRaw) && (int)$updDocenteRaw > 0) ? (int)$updDocenteRaw : null;

        if ($updId > 0 && $updCodigo !== '' && $updNombre !== '') {
            try {
                $colsStmt = $pdo->query("SHOW COLUMNS FROM `unidades_curriculares`");
                $colsUc = array_column($colsStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

                $sets = [];
                $params = ['id' => $updId];
                $fieldsMap = [
                    'codigo' => $updCodigo,
                    'nombre' => $updNombre,
                    'nivel_o_trayecto' => $updNivel !== '' ? $updNivel : null,
                    'turno' => $updTurno,
                    'modalidad' => $updTurno,
                    'estado' => $updEstado,
                    'docente_id' => $updDocenteId,
                ];

                foreach ($fieldsMap as $col => $val) {
                    if (in_array($col, $colsUc, true)) {
                        $sets[] = "`{$col}` = :{$col}";
                        $params[$col] = $val;
                    }
                }

                if (!empty($sets)) {
                    $stmtUpd = $pdo->prepare("UPDATE `unidades_curriculares` SET " . implode(', ', $sets) . " WHERE id = :id");
                    $stmtUpd->execute($params);
                    $ucMessage = "Unidad curricular «{$updCodigo} - {$updNombre}» actualizada correctamente.";
                    $unidadesCurriculares = $pdo->query("SELECT * FROM `unidades_curriculares` ORDER BY codigo ASC")->fetchAll(PDO::FETCH_ASSOC);
                    $editingUc = null;
                }
            } catch (Throwable $e) {
                $ucError = 'Error al actualizar la unidad curricular: ' . $e->getMessage();
            }
        }
    } elseif ($postUcAction === 'delete_uc') {
        $delId = (int)($_POST['uc_id'] ?? 0);
        if ($delId > 0) {
            try {
                $stmtDel = $pdo->prepare("DELETE FROM `unidades_curriculares` WHERE id = :id");
                $stmtDel->execute(['id' => $delId]);
                $ucMessage = 'Unidad curricular eliminada correctamente.';
                $unidadesCurriculares = $pdo->query("SELECT * FROM `unidades_curriculares` ORDER BY codigo ASC")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $ucError = 'No se pudo eliminar: ' . $e->getMessage();
            }
        }
    }
}

$editUcId = (int)($editingUc['id'] ?? 0);
$valCodigo = (string)($editingUc['codigo'] ?? '');
$valNombre = (string)($editingUc['nombre'] ?? '');
$valNivel = (string)($editingUc['nivel_o_trayecto'] ?? '');
$valTurno = (string)($editingUc['turno'] ?? ($editingUc['modalidad'] ?? 'Mañana'));
$valEstado = (string)($editingUc['estado'] ?? 'Activa');
$valDocenteId = (int)($editingUc['docente_id'] ?? 0);
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <h3 style="margin:0;"><?= $editingUc ? 'Editar Unidad Curricular / Materia' : 'Unidades Curriculares / Materias' ?></h3>
        <?php if ($editingUc): ?>
            <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>" class="btn btn-secondary">Cancelar</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($ucMessage)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($ucMessage) ?></div>
    <?php endif; ?>
    <?php if (!empty($ucError)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($ucError) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" style="margin-bottom:18px;">
        <input type="hidden" name="uc_action" value="<?= $editingUc ? 'update_uc' : 'create_uc' ?>">
        <?php if ($editingUc): ?>
            <input type="hidden" name="uc_id" value="<?= $editUcId ?>">
        <?php endif; ?>

        <div class="grid-3">
            <div class="form-group">
                <label>Código</label>
                <input type="text" name="codigo" class="form-control" value="<?= htmlspecialchars($valCodigo) ?>" placeholder="Ej. MAT-101" required>
            </div>
            <div class="form-group">
                <label>Nombre de la Unidad Curricular</label>
                <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($valNombre) ?>" placeholder="Ej. Matemática / Programación I" required>
            </div>
            <div class="form-group">
                <label>Nivel / Grado / Trayecto</label>
                <input type="text" name="nivel_o_trayecto" class="form-control" value="<?= htmlspecialchars($valNivel) ?>" placeholder="Ej. 1er Año / Trayecto I">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Turno / Modalidad</label>
                <select name="turno" class="form-control">
                    <option value="Mañana" <?= $valTurno === 'Mañana' ? 'selected' : '' ?>>Mañana</option>
                    <option value="Tarde" <?= $valTurno === 'Tarde' ? 'selected' : '' ?>>Tarde</option>
                    <option value="Noche" <?= $valTurno === 'Noche' ? 'selected' : '' ?>>Noche</option>
                    <option value="Semipresencial" <?= $valTurno === 'Semipresencial' ? 'selected' : '' ?>>Semipresencial</option>
                </select>
            </div>
            <div class="form-group">
                <label>Estado de la Unidad</label>
                <select name="estado" class="form-control">
                    <option value="Activa" <?= $valEstado === 'Activa' ? 'selected' : '' ?>>Activa</option>
                    <option value="Inactiva" <?= $valEstado === 'Inactiva' ? 'selected' : '' ?>>Inactiva</option>
                </select>
            </div>
            <div class="form-group">
                <label>Docente Asignado (Opcional)</label>
                <select name="docente_id" class="form-control">
                    <option value="">-- Sin asignar por ahora --</option>
                    <?php foreach ($docentes as $doc): ?>
                        <?php
                        $docId = (int)($doc['id'] ?? 0);
                        $docLabel = trim(($doc['cedula'] ?? '') . ' - ' . ($doc['apellidos'] ?? '') . ', ' . ($doc['nombres'] ?? ''));
                        if (!empty($doc['cargo'])) {
                            $docLabel .= ' (' . $doc['cargo'] . ')';
                        }
                        ?>
                        <option value="<?= $docId ?>" <?= $valDocenteId === $docId ? 'selected' : '' ?>><?= htmlspecialchars($docLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary"><?= $editingUc ? 'Actualizar Unidad Curricular' : 'Guardar Unidad Curricular' ?></button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Nivel / Trayecto</th>
                    <th>Turno / Modalidad</th>
                    <th>Docente Asignado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($unidadesCurriculares)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;">Aún no hay unidades curriculares registradas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($unidadesCurriculares as $uc): ?>
                        <?php
                        $ucIdRow = (int)($uc['id'] ?? 0);
                        $assignedDocId = (int)($uc['docente_id'] ?? 0);
                        $assignedDocText = $assignedDocId > 0
                            ? ($docenteMap[$assignedDocId] ?? ('Docente #' . $assignedDocId))
                            : 'Sin asignar';
                        $turnoVal = (string)($uc['turno'] ?? ($uc['modalidad'] ?? 'Mañana'));
                        ?>
                        <tr>
                            <td><?= $ucIdRow ?></td>
                            <td><strong><?= htmlspecialchars((string)($uc['codigo'] ?? '')) ?></strong></td>
                            <td><?= htmlspecialchars((string)($uc['nombre'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string)($uc['nivel_o_trayecto'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($turnoVal) ?></td>
                            <td><?= htmlspecialchars($assignedDocText) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>&edit_uc_id=<?= $ucIdRow ?>" class="btn btn-primary" style="padding:4px 9px;font-size:0.78rem;margin-right:4px;">Editar</a>
                                <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" style="display:inline;" onsubmit="return confirm('¿Eliminar esta unidad curricular?');">
                                    <input type="hidden" name="uc_action" value="delete_uc">
                                    <input type="hidden" name="uc_id" value="<?= $ucIdRow ?>">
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