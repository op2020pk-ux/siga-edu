<?php
// /opt/lampp/htdocs/siga-edu/modules/calificaciones/views/plan_evaluacion.php
$rutaActual = (string)($data['current_route'] ?? 'plan_evaluacion');
$unidadesCurriculares = $data['unidadesCurriculares'] ?? ($data['materias'] ?? []);
$lapsosList = $data['lapsos'] ?? [];
$docentes = $data['docentes'] ?? [];
$docenteMap = $data['docenteMap'] ?? [];
$cfgInst = $data['config'] ?? [];

$pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
$planMessage = $data['planMessage'] ?? null;
$planError   = $data['planError'] ?? null;
$planEvaluaciones = [];
$ponderacionTotalPorUcLapso = [];
$docentePorUcId = [];
$editingEval = null;

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
if (!isset($_SESSION['siga_tipos_evaluacion_custom']) || !is_array($_SESSION['siga_tipos_evaluacion_custom'])) {
    $_SESSION['siga_tipos_evaluacion_custom'] = [];
}

$nombresDocentePorId = [];
foreach ($docenteMap as $kId => $labelDoc) {
    $cleanLabel = preg_replace('/\s*\([^)]*\)\s*$/', '', (string)$labelDoc);
    if (str_contains($cleanLabel, ' - ')) {
        $partes = explode(' - ', $cleanLabel, 2);
        $cleanLabel = trim($partes[1]);
    }
    if (str_contains($cleanLabel, ', ')) {
        $partesNom = explode(', ', $cleanLabel, 2);
        $cleanLabel = trim($partesNom[1] . ' ' . $partesNom[0]);
    }
    if ($cleanLabel !== '') {
        $nombresDocentePorId[(int)$kId] = $cleanLabel;
    }
}
foreach ($docentes as $docItem) {
    $dId = (int)($docItem['id'] ?? 0);
    $dNom = trim((string)($docItem['nombres'] ?? '') . ' ' . (string)($docItem['apellidos'] ?? ''));
    if ($dId > 0 && $dNom !== '') {
        $nombresDocentePorId[$dId] = $dNom;
    }
}

foreach ($unidadesCurriculares as $ucItem) {
    $ucIdTmp = (int)($ucItem['id'] ?? 0);
    $docIdTmp = (int)($ucItem['docente_id'] ?? 0);
    if ($ucIdTmp > 0 && $docIdTmp > 0 && isset($nombresDocentePorId[$docIdTmp])) {
        $docentePorUcId[$ucIdTmp] = $nombresDocentePorId[$docIdTmp];
    }
}

if ($pdo instanceof PDO) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `plan_evaluacion` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `unidad_curricular_id` INT NOT NULL,
            `lapso_corte_id` INT NOT NULL,
            `docente_id` INT DEFAULT NULL,
            `titulo_evaluacion` VARCHAR(160) NOT NULL,
            `tipo_evaluacion` VARCHAR(60) NOT NULL DEFAULT 'Evaluación',
            `ponderacion_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `nota_maxima` DECIMAL(5,2) NOT NULL DEFAULT 20.00,
            `fecha_evaluacion` DATE DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT `fk_plan_uc` FOREIGN KEY (`unidad_curricular_id`) REFERENCES `unidades_curriculares`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_plan_lapso` FOREIGN KEY (`lapso_corte_id`) REFERENCES `lapsos_cortes`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_plan_docente` FOREIGN KEY (`docente_id`) REFERENCES `usuarios`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if (empty($cfgInst)) {
            try {
                $stmtCfg = $pdo->query("SELECT * FROM configuracion_sistema WHERE id = 1 LIMIT 1");
                if ($stmtCfg) {
                    $cfgInst = $stmtCfg->fetch(PDO::FETCH_ASSOC) ?: [];
                }
            } catch (Throwable $e) {
                $cfgInst = [];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['plan_action'])) {
            $planAction = (string)$_POST['plan_action'];

            if ($planAction === 'create_eval' || $planAction === 'update_eval') {
                $evalIdEdit    = (int)($_POST['eval_id'] ?? 0);
                $ucIdEval      = (int)($_POST['unidad_curricular_id'] ?? 0);
                $lapsoIdEval   = (int)($_POST['lapso_corte_id'] ?? 0);
                $tituloEval    = trim((string)($_POST['titulo_evaluacion'] ?? ''));
                $tipoSelect    = trim((string)($_POST['tipo_evaluacion'] ?? ''));
                $tipoCustom    = trim((string)($_POST['tipo_evaluacion_custom'] ?? ''));
                $tipoEval      = $tipoCustom !== '' ? $tipoCustom : ($tipoSelect !== '' ? $tipoSelect : 'Evaluación');
                $ponderacion   = (float)($_POST['ponderacion_pct'] ?? 0);
                $fechaEval     = trim((string)($_POST['fecha_evaluacion'] ?? ''));

                if ($tipoCustom !== '' && !in_array($tipoCustom, $_SESSION['siga_tipos_evaluacion_custom'], true)) {
                    $_SESSION['siga_tipos_evaluacion_custom'][] = $tipoCustom;
                }

                $docenteIdEval = null;
                $stmtDocUc = $pdo->prepare("SELECT docente_id FROM unidades_curriculares WHERE id = :uc LIMIT 1");
                $stmtDocUc->execute(['uc' => $ucIdEval]);
                $docUcVal = $stmtDocUc->fetchColumn();
                if (!empty($docUcVal)) {
                    $docenteIdEval = (int)$docUcVal;
                } elseif (!empty($_SESSION['user_id'])) {
                    $docenteIdEval = (int)$_SESSION['user_id'];
                }

                if ($ucIdEval <= 0 || $lapsoIdEval <= 0 || $tituloEval === '' || $ponderacion <= 0 || $ponderacion > 100) {
                    $planError = 'Completa la asignatura, el lapso, el nombre de la evaluación y una ponderación válida (mayor a 0 y hasta 100%).';
                } else {
                    if ($planAction === 'update_eval' && $evalIdEdit > 0) {
                        $stmtSuma = $pdo->prepare("SELECT COALESCE(SUM(ponderacion_pct), 0) FROM plan_evaluacion WHERE unidad_curricular_id = :uc AND lapso_corte_id = :lap AND id != :id");
                        $stmtSuma->execute(['uc' => $ucIdEval, 'lap' => $lapsoIdEval, 'id' => $evalIdEdit]);
                    } else {
                        $stmtSuma = $pdo->prepare("SELECT COALESCE(SUM(ponderacion_pct), 0) FROM plan_evaluacion WHERE unidad_curricular_id = :uc AND lapso_corte_id = :lap");
                        $stmtSuma->execute(['uc' => $ucIdEval, 'lap' => $lapsoIdEval]);
                    }
                    $sumaActual = (float)$stmtSuma->fetchColumn();

                    if (($sumaActual + $ponderacion) > 100.01) {
                        $disponible = max(0, 100 - $sumaActual);
                        $planError = "La ponderación excede el 100% del lapso (actualmente hay {$sumaActual}% asignado; disponible: {$disponible}%).";
                    } else {
                        if ($planAction === 'update_eval' && $evalIdEdit > 0) {
                            $stmtUpdEval = $pdo->prepare("UPDATE plan_evaluacion
                                SET unidad_curricular_id = :uc,
                                    lapso_corte_id = :lap,
                                    docente_id = :doc,
                                    titulo_evaluacion = :tit,
                                    tipo_evaluacion = :tipo,
                                    ponderacion_pct = :pond,
                                    fecha_evaluacion = :fec
                                WHERE id = :id");
                            $stmtUpdEval->execute([
                                'uc'   => $ucIdEval,
                                'lap'  => $lapsoIdEval,
                                'doc'  => $docenteIdEval,
                                'tit'  => $tituloEval,
                                'tipo' => $tipoEval,
                                'pond' => $ponderacion,
                                'fec'  => $fechaEval !== '' ? $fechaEval : null,
                                'id'   => $evalIdEdit,
                            ]);
                            $planMessage = 'Evaluación del plan actualizada correctamente.';
                        } else {
                            $stmtInsEval = $pdo->prepare("INSERT INTO plan_evaluacion
                                (unidad_curricular_id, lapso_corte_id, docente_id, titulo_evaluacion, tipo_evaluacion, ponderacion_pct, nota_maxima, fecha_evaluacion)
                                VALUES (:uc, :lap, :doc, :tit, :tipo, :pond, 20.00, :fec)");
                            $stmtInsEval->execute([
                                'uc'   => $ucIdEval,
                                'lap'  => $lapsoIdEval,
                                'doc'  => $docenteIdEval,
                                'tit'  => $tituloEval,
                                'tipo' => $tipoEval,
                                'pond' => $ponderacion,
                                'fec'  => $fechaEval !== '' ? $fechaEval : null,
                            ]);
                            $planMessage = 'Evaluación agregada al plan del lapso correctamente.';
                        }
                    }
                }
            } elseif ($planAction === 'delete_eval') {
                $evalId = (int)($_POST['eval_id'] ?? 0);
                if ($evalId > 0) {
                    $stmtDelEval = $pdo->prepare("DELETE FROM plan_evaluacion WHERE id = :id");
                    $stmtDelEval->execute(['id' => $evalId]);
                    $planMessage = 'Evaluación eliminada del plan.';
                }
            }
        }

        if (isset($_GET['edit_eval_id']) && (int)$_GET['edit_eval_id'] > 0) {
            $stmtEditEval = $pdo->prepare("SELECT * FROM plan_evaluacion WHERE id = :id LIMIT 1");
            $stmtEditEval->execute(['id' => (int)$_GET['edit_eval_id']]);
            $editingEval = $stmtEditEval->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $sqlPlan = "SELECT pe.*,
                           uc.codigo AS uc_codigo,
                           uc.nombre AS uc_nombre,
                           uc.nivel_o_trayecto AS uc_nivel,
                           uc.docente_id AS uc_docente_id,
                           lc.nombre AS lapso_nombre,
                           TRIM(CONCAT(COALESCE(u_uc.nombres, ''), ' ', COALESCE(u_uc.apellidos, ''))) AS docente_uc_nombre,
                           TRIM(CONCAT(COALESCE(u_fp.nombres, ''), ' ', COALESCE(u_fp.apellidos, ''))) AS docente_fp_nombre,
                           TRIM(CONCAT(COALESCE(u_pe.nombres, ''), ' ', COALESCE(u_pe.apellidos, ''))) AS docente_pe_nombre
                    FROM plan_evaluacion pe
                    INNER JOIN unidades_curriculares uc ON uc.id = pe.unidad_curricular_id
                    INNER JOIN lapsos_cortes lc ON lc.id = pe.lapso_corte_id
                    LEFT JOIN usuarios u_uc ON u_uc.id = uc.docente_id
                    LEFT JOIN fichas_personal fp_uc ON fp_uc.id = uc.docente_id
                    LEFT JOIN usuarios u_fp ON u_fp.id = fp_uc.usuario_id
                    LEFT JOIN usuarios u_pe ON u_pe.id = pe.docente_id
                    ORDER BY pe.lapso_corte_id ASC, pe.id ASC";
        $planEvaluaciones = $pdo->query($sqlPlan)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($planEvaluaciones as &$peRow) {
            $ucIdFila = (int)($peRow['unidad_curricular_id'] ?? 0);
            $docIdUcFila = (int)($peRow['uc_docente_id'] ?? 0);
            $nombreDocResuelto = trim((string)($peRow['docente_uc_nombre'] ?? ''));

            if ($nombreDocResuelto === '') {
                $nombreDocResuelto = trim((string)($peRow['docente_fp_nombre'] ?? ''));
            }
            if ($nombreDocResuelto === '' && $docIdUcFila > 0 && isset($nombresDocentePorId[$docIdUcFila])) {
                $nombreDocResuelto = $nombresDocentePorId[$docIdUcFila];
            }
            if ($nombreDocResuelto === '' && $ucIdFila > 0 && isset($docentePorUcId[$ucIdFila])) {
                $nombreDocResuelto = $docentePorUcId[$ucIdFila];
            }
            if ($nombreDocResuelto === '') {
                $nombreDocResuelto = trim((string)($peRow['docente_pe_nombre'] ?? ''));
            }

            $peRow['docente_resuelto'] = $nombreDocResuelto !== '' ? $nombreDocResuelto : 'Sin asignar';

            $keyPlan = $ucIdFila . '_' . ((int)$peRow['lapso_corte_id']);
            $ponderacionTotalPorUcLapso[$keyPlan] = ($ponderacionTotalPorUcLapso[$keyPlan] ?? 0.0) + (float)$peRow['ponderacion_pct'];
        }
        unset($peRow);
    } catch (Throwable $e) {
        $planError = $planError ?? ('No se pudo cargar el plan de evaluación: ' . $e->getMessage());
    }
}

$selPlanUc = (int)($editingEval['unidad_curricular_id'] ?? ($_GET['plan_uc_id'] ?? ($unidadesCurriculares[0]['id'] ?? 0)));
$selPlanLap = (int)($editingEval['lapso_corte_id'] ?? ($_GET['plan_lap_id'] ?? ($lapsosList[0]['id'] ?? 0)));
$selPlanTipo = (string)($editingEval['tipo_evaluacion'] ?? 'Evaluación escrita / Parcial');
$selPlanTipoCustom = $editingEval ? (string)($editingEval['tipo_evaluacion'] ?? '') : '';
$selPlanTitulo = (string)($editingEval['titulo_evaluacion'] ?? '');
$selPlanPond = isset($editingEval['ponderacion_pct']) ? (string)$editingEval['ponderacion_pct'] : '';
$selPlanFecha = (string)($editingEval['fecha_evaluacion'] ?? '');

$tiposBase = [
    'Evaluación escrita / Parcial',
    'Taller / Actividad práctica',
    'Exposición / Defensa',
    'Proyecto / Informe',
    'Participación / Asistencia',
];
$tiposEvalCatalogo = $tiposBase;
foreach ($_SESSION['siga_tipos_evaluacion_custom'] as $tSes) {
    $tSesTrim = trim((string)$tSes);
    if ($tSesTrim !== '' && !in_array($tSesTrim, $tiposEvalCatalogo, true)) {
        $tiposEvalCatalogo[] = $tSesTrim;
    }
}
foreach ($planEvaluaciones as $peTipoRow) {
    $tBdTrim = trim((string)($peTipoRow['tipo_evaluacion'] ?? ''));
    if ($tBdTrim !== '' && !in_array($tBdTrim, $tiposEvalCatalogo, true)) {
        $tiposEvalCatalogo[] = $tBdTrim;
    }
}

$candidatosLogo = [];
foreach (['logo_url', 'logo', 'logo_institucion', 'ruta_logo', 'imagen_logo'] as $campoLogo) {
    if (!empty($cfgInst[$campoLogo])) {
        $candidatosLogo[] = trim((string)$cfgInst[$campoLogo]);
    }
}
$candidatosLogo[] = 'img_sistema/logo-institucion.png';
$candidatosLogo[] = 'img_sistema/logo.png';
$candidatosLogo[] = 'uploads/logo-institucion.png';
$candidatosLogo[] = 'uploads/logo.png';

$baseAppDir = '/opt/lampp/htdocs/siga-edu';
$logoSrcFinal = '';

foreach ($candidatosLogo as $cand) {
    if ($cand === '') {
        continue;
    }
    if (str_starts_with($cand, 'data:image/')) {
        $logoSrcFinal = $cand;
        break;
    }
    if (str_starts_with($cand, 'http://') || str_starts_with($cand, 'https://')) {
        $logoSrcFinal = $cand;
        break;
    }

    $relLimpio = ltrim($cand, '/');
    $posiblesArchivos = [
        $baseAppDir . '/' . $relLimpio,
        $baseAppDir . '/public/' . $relLimpio,
        $baseAppDir . '/public/' . preg_replace('#^public/#', '', $relLimpio),
    ];

    foreach ($posiblesArchivos as $rutaFisica) {
        if (is_file($rutaFisica) && is_readable($rutaFisica)) {
            $ext = strtolower(pathinfo($rutaFisica, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
                'svg'  => 'image/svg+xml',
                default => 'image/png',
            };
            $contenidoBin = @file_get_contents($rutaFisica);
            if ($contenidoBin !== false && $contenidoBin !== '') {
                $logoSrcFinal = 'data:' . $mime . ';base64,' . base64_encode($contenidoBin);
                break 2;
            }
        }
    }

    if ($logoSrcFinal === '') {
        if (str_starts_with($cand, '/')) {
            $logoSrcFinal = $cand;
        } elseif (str_starts_with($relLimpio, 'public/')) {
            $logoSrcFinal = $relLimpio;
        } else {
            $logoSrcFinal = 'public/' . $relLimpio;
        }
    }
}

$nombreInstitucionReporte = trim((string)($cfgInst['nombre_institucion'] ?? 'Unidad Educativa y Universitaria SIGA-EDU'));

$ucEscogidaId = (int)($_GET['ver_plan_uc_id'] ?? 0);
$ucEscogidaInfo = null;
foreach ($unidadesCurriculares as $ucOpt) {
    if ((int)($ucOpt['id'] ?? 0) === $ucEscogidaId) {
        $ucEscogidaInfo = $ucOpt;
        break;
    }
}

$profesorPlanEscogido = 'Sin asignar';
if ($ucEscogidaId > 0 && isset($docentePorUcId[$ucEscogidaId])) {
    $profesorPlanEscogido = $docentePorUcId[$ucEscogidaId];
}

$evaluacionesUcEscogida = [];
$totalPondUcEscogida = 0.0;
if ($ucEscogidaId > 0) {
    foreach ($planEvaluaciones as $peItem) {
        if ((int)($peItem['unidad_curricular_id'] ?? 0) === $ucEscogidaId) {
            $evaluacionesUcEscogida[] = $peItem;
            $totalPondUcEscogida += (float)($peItem['ponderacion_pct'] ?? 0);
            if ($profesorPlanEscogido === 'Sin asignar' && !empty($peItem['docente_resuelto']) && $peItem['docente_resuelto'] !== 'Sin asignar') {
                $profesorPlanEscogido = (string)$peItem['docente_resuelto'];
            }
        }
    }
}
?>
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <h3 style="margin:0;"><?= $editingEval ? 'Editar Evaluación del Plan' : 'Plan de Evaluación por Asignatura y Lapso' ?></h3>
        <?php if ($editingEval): ?>
            <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>&plan_uc_id=<?= (int)$selPlanUc ?>&plan_lap_id=<?= (int)$selPlanLap ?>" class="btn btn-secondary">Cancelar Edición</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($planMessage)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($planMessage) ?></div>
    <?php endif; ?>
    <?php if (!empty($planError)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($planError) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" style="margin-bottom:14px;">
        <input type="hidden" name="plan_action" value="<?= $editingEval ? 'update_eval' : 'create_eval' ?>">
        <?php if ($editingEval): ?>
            <input type="hidden" name="eval_id" value="<?= (int)$editingEval['id'] ?>">
        <?php endif; ?>

        <div class="grid-3">
            <div class="form-group">
                <label>Asignatura / Unidad Curricular</label>
                <select name="unidad_curricular_id" class="form-control" required>
                    <?php foreach ($unidadesCurriculares as $m): ?>
                        <?php $mId = (int)$m['id']; ?>
                        <option value="<?= $mId ?>" <?= $mId === $selPlanUc ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($m['codigo'] ?? '') . ' - ' . ($m['nombre'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Lapso / Corte</label>
                <select name="lapso_corte_id" class="form-control" required>
                    <?php if (empty($lapsosList)): ?>
                        <option value="">-- Agrega un Lapso / Corte primero --</option>
                    <?php else: ?>
                        <?php foreach ($lapsosList as $l): ?>
                            <?php $lId = (int)$l['id']; ?>
                            <option value="<?= $lId ?>" <?= $lId === $selPlanLap ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)($l['nombre'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tipo de Evaluación</label>
                <select id="tipoEvalSelect" name="tipo_evaluacion" class="form-control" onchange="sincronizarTipoEval(this.value)">
                    <?php foreach ($tiposEvalCatalogo as $tipoOpt): ?>
                        <option value="<?= htmlspecialchars($tipoOpt) ?>" <?= $selPlanTipo === $tipoOpt ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tipoOpt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text"
                       id="tipoEvalCustom"
                       name="tipo_evaluacion_custom"
                       class="form-control"
                       value="<?= htmlspecialchars($selPlanTipoCustom) ?>"
                       placeholder="Agregar otra forma o cambiar esta..."
                       style="margin-top:6px;">
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Nombre / Descripción de la Evaluación</label>
                <input type="text" name="titulo_evaluacion" class="form-control" value="<?= htmlspecialchars($selPlanTitulo) ?>" placeholder="Ej. Examen Parcial I / Práctica de Laboratorio" required>
            </div>
            <div class="form-group">
                <label>Ponderación (% del Lapso)</label>
                <input type="number" step="0.01" min="0.01" max="100" name="ponderacion_pct" class="form-control" value="<?= htmlspecialchars($selPlanPond) ?>" placeholder="Ej. 25 o 30" required>
            </div>
            <div class="form-group">
                <label>Fecha (Opcional)</label>
                <input type="date" name="fecha_evaluacion" class="form-control" value="<?= htmlspecialchars($selPlanFecha) ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $editingEval ? 'Guardar Cambios de Evaluación' : 'Agregar al Plan de Evaluación' ?>
        </button>
    </form>

    <form method="get" action="index.php" style="display:flex;gap:8px;align-items:center;margin-bottom:18px;flex-wrap:wrap;">
        <input type="hidden" name="route" value="<?= htmlspecialchars($rutaActual) ?>">
        <select name="ver_plan_uc_id" class="form-control" style="min-width:260px;" onchange="if(this.value){ this.form.submit(); }">
            <option value="">-- Escoger Asignatura / Unidad Curricular --</option>
            <?php foreach ($unidadesCurriculares as $mPdf): ?>
                <?php $mPdfId = (int)$mPdf['id']; ?>
                <option value="<?= $mPdfId ?>" <?= $mPdfId === $ucEscogidaId ? 'selected' : '' ?>>
                    <?= htmlspecialchars(($mPdf['codigo'] ?? '') . ' - ' . ($mPdf['nombre'] ?? '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($ucEscogidaId > 0): ?>
            <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>" class="btn btn-secondary">Cerrar Vista del Plan</a>
        <?php endif; ?>
    </form>

    <?php if ($ucEscogidaId > 0 && $ucEscogidaInfo): ?>
        <?php
        $restantePond = max(0, 100.0 - $totalPondUcEscogida);
        $estadoPlanTxt = ($restantePond <= 0.01)
            ? 'Plan completo 100%'
            : ('En progreso — ' . number_format($totalPondUcEscogida, 2) . '% de 100%');
        $nivelUcEscogida = trim((string)($ucEscogidaInfo['nivel_o_trayecto'] ?? ''));
        $tituloUcEscogida = trim((string)($ucEscogidaInfo['codigo'] ?? '')) . ' - ' . trim((string)($ucEscogidaInfo['nombre'] ?? ''));
        ?>
        <div id="hojaPlanEvaluacionEscogido" style="border:1px solid #cbd5e1;border-radius:10px;padding:24px;margin-bottom:20px;background:#ffffff;box-shadow:0 2px 10px rgba(15,23,42,0.05);">
            <div style="display:flex;justify-content:flex-end;margin-bottom:10px;">
                <button type="button" onclick="imprimirHojaPlanEscogido()" class="btn btn-primary">Guardar / Imprimir PDF</button>
            </div>

            <div class="plan-reporte-cabecera" style="text-align:center;border-bottom:2px solid #0f172a;padding-bottom:16px;margin-bottom:18px;">
                <img id="logoPlanEvaluacionImg"
                     src="<?= htmlspecialchars($logoSrcFinal) ?>"
                     alt="Logo de la Institución"
                     onerror="resolverLogoRespaldo(this);"
                     style="max-height:78px;max-width:180px;width:auto;margin:0 auto 10px auto;display:block;object-fit:contain;">
                <h2 style="margin:0 0 4px 0;font-size:1.35rem;color:#0f172a;text-align:center;">
                    <?= htmlspecialchars($nombreInstitucionReporte) ?>
                </h2>
                <div style="font-size:0.85rem;font-weight:700;letter-spacing:0.6px;color:#475569;text-transform:uppercase;margin-bottom:12px;">
                    REPORTE DE PLAN DE EVALUACIÓN
                </div>
                <div style="font-size:1.05rem;font-weight:700;color:#0f172a;margin-bottom:6px;">
                    Plan de Evaluación — <?= htmlspecialchars($tituloUcEscogida) ?>
                </div>
                <div style="font-size:0.9rem;color:#334155;">
                    <strong>Profesor:</strong> <?= htmlspecialchars($profesorPlanEscogido) ?>
                    <?php if ($nivelUcEscogida !== ''): ?>
                        | <strong>Nivel / Trayecto:</strong> <?= htmlspecialchars($nivelUcEscogida) ?>
                    <?php endif; ?>
                    | <strong>Acumulado:</strong> <?= number_format($totalPondUcEscogida, 2) ?>% (<?= htmlspecialchars($estadoPlanTxt) ?>)
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Lapso / Corte</th>
                            <th>Evaluación</th>
                            <th>Tipo</th>
                            <th>Fecha</th>
                            <th style="text-align:right;">Ponderación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($evaluacionesUcEscogida)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center;">Aún no hay evaluaciones registradas para esta unidad curricular.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($evaluacionesUcEscogida as $evEsc): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)($evEsc['lapso_nombre'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($evEsc['titulo_evaluacion'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($evEsc['tipo_evaluacion'] ?? '')) ?></td>
                                    <td><?= htmlspecialchars((string)($evEsc['fecha_evaluacion'] ?: '—')) ?></td>
                                    <td style="text-align:right;"><strong><?= number_format((float)($evEsc['ponderacion_pct'] ?? 0), 2) ?>%</strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:#f8fafc;font-weight:700;">
                            <td colspan="4" style="text-align:right;">Total Ponderación del Plan:</td>
                            <td style="text-align:right;"><?= number_format($totalPondUcEscogida, 2) ?>%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="plan-reporte-firma" style="margin-top:42px;text-align:center;">
                <p style="max-width:560px;margin:0 auto 38px auto;font-size:0.88rem;color:#334155;line-height:1.5;">
                    El docente suscrito asume el compromiso de cumplir y aplicar el presente plan de evaluación conforme a la ponderación establecida para <strong><?= htmlspecialchars($tituloUcEscogida) ?></strong>.
                </p>
                <div style="width:290px;margin:0 auto;border-top:1.5px solid #0f172a;padding-top:8px;">
                    <div style="font-weight:700;font-size:0.95rem;color:#0f172a;"><?= htmlspecialchars($profesorPlanEscogido) ?></div>
                    <div style="font-size:0.82rem;color:#475569;margin-top:2px;">Firma del Docente — Compromiso de Plan de Evaluación</div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Asignatura / UC</th>
                    <th>Lapso / Corte</th>
                    <th>Evaluación</th>
                    <th>Tipo</th>
                    <th>Ponderación</th>
                    <th>Total Plan Lapso</th>
                    <th>Docente</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($planEvaluaciones)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;">Aún no hay evaluaciones registradas en el plan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($planEvaluaciones as $pe): ?>
                        <?php
                        $ucIdRow = (int)$pe['unidad_curricular_id'];
                        $lapIdRow = (int)$pe['lapso_corte_id'];
                        $keyPlan = $ucIdRow . '_' . $lapIdRow;
                        $totalPlan = (float)($ponderacionTotalPorUcLapso[$keyPlan] ?? 0);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars(($pe['uc_codigo'] ?? '') . ' - ' . ($pe['uc_nombre'] ?? '')) ?></strong></td>
                            <td><?= htmlspecialchars((string)($pe['lapso_nombre'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string)($pe['titulo_evaluacion'] ?? '')) ?></td>
                            <td><?= htmlspecialchars((string)($pe['tipo_evaluacion'] ?? '')) ?></td>
                            <td><strong><?= number_format((float)($pe['ponderacion_pct'] ?? 0), 2) ?>%</strong></td>
                            <td>
                                <strong><?= number_format($totalPlan, 2) ?>%</strong>
                                <?php if (abs($totalPlan - 100.0) < 0.02): ?>
                                    <span style="color:#15803d;font-size:0.78rem;">(Completo)</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string)($pe['docente_resuelto'] ?? 'Sin asignar')) ?></td>
                            <td style="white-space:nowrap;">
                                <div style="display:flex;gap:5px;align-items:center;">
                                    <a href="index.php?route=<?= htmlspecialchars($rutaActual) ?>&edit_eval_id=<?= (int)($pe['id'] ?? 0) ?>&plan_uc_id=<?= $ucIdRow ?>&plan_lap_id=<?= $lapIdRow ?>" class="btn btn-accent" style="padding:4px 9px;font-size:0.78rem;">Editar</a>
                                    <form method="post" action="index.php?route=<?= htmlspecialchars($rutaActual) ?>" onsubmit="return confirm('¿Eliminar esta evaluación del plan?');" style="display:inline;margin:0;">
                                        <input type="hidden" name="plan_action" value="delete_eval">
                                        <input type="hidden" name="eval_id" value="<?= (int)($pe['id'] ?? 0) ?>">
                                        <button type="submit" class="btn btn-secondary" style="padding:4px 9px;font-size:0.78rem;">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function sincronizarTipoEval(valorSeleccionado) {
    const customInput = document.getElementById('tipoEvalCustom');
    if (customInput && valorSeleccionado) {
        customInput.placeholder = 'Opcional: escribir otra forma o cambiar "' + valorSeleccionado + '"...';
    }
}

function resolverLogoRespaldo(imgEl) {
    if (!imgEl || imgEl.dataset.fallbackDone === '1') {
        if (imgEl) imgEl.style.display = 'none';
        return;
    }
    imgEl.dataset.fallbackDone = '1';

    const imgsPagina = Array.from(document.querySelectorAll('img')).filter(el => el !== imgEl && el.complete && el.naturalWidth > 0);
    const logoSidebar = imgsPagina.find(el => {
        const src = (el.getAttribute('src') || '').toLowerCase();
        return src.includes('logo') || el.closest('aside, nav, .sidebar, header');
    });

    if (logoSidebar && logoSidebar.currentSrc) {
        imgEl.src = logoSidebar.currentSrc;
    } else {
        imgEl.style.display = 'none';
    }
}

function imprimirHojaPlanEscogido() {
    const hoja = document.getElementById('hojaPlanEvaluacionEscogido');
    if (!hoja) {
        return;
    }
    const clone = hoja.cloneNode(true);
    clone.querySelectorAll('button').forEach(btn => btn.remove());

    const origImg = hoja.querySelector('#logoPlanEvaluacionImg');
    const cloneImg = clone.querySelector('#logoPlanEvaluacionImg');
    if (cloneImg) {
        if (origImg && origImg.complete && origImg.naturalWidth > 0 && origImg.style.display !== 'none') {
            cloneImg.src = origImg.currentSrc || origImg.src;
            cloneImg.style.display = 'block';
        } else {
            cloneImg.remove();
        }
    }

    const win = window.open('', '_blank', 'width=920,height=740');
    if (!win) {
        return;
    }
    win.document.open();
    win.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Reporte de Plan de Evaluación</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    color: #0f172a;
                    padding: 28px 34px;
                    margin: 0;
                }
                .plan-reporte-cabecera {
                    text-align: center !important;
                    border-bottom: 2px solid #0f172a !important;
                    padding-bottom: 16px !important;
                    margin-bottom: 18px !important;
                }
                .plan-reporte-cabecera img {
                    max-height: 78px !important;
                    max-width: 180px !important;
                    width: auto !important;
                    margin: 0 auto 10px auto !important;
                    display: block !important;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 12px;
                    font-size: 13px;
                }
                th, td {
                    border: 1px solid #cbd5e1;
                    padding: 8px 10px;
                    text-align: left;
                }
                th {
                    background: #f1f5f9;
                    font-weight: 700;
                }
                tfoot td {
                    background: #f8fafc;
                    font-weight: 700;
                }
                .plan-reporte-firma {
                    margin-top: 48px !important;
                    text-align: center !important;
                }
            </style>
        </head>
        <body>
            ${clone.innerHTML}
        </body>
        </html>
    `);
    win.document.close();
    win.focus();
    setTimeout(() => win.print(), 250);
}
</script>