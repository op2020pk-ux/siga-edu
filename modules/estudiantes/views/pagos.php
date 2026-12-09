<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/views/pagos.php
$estudiantes = $data['students'] ?? [];
$menciones = $data['menciones'] ?? [];
$selectedStudent = $data['selected_student'] ?? null;
$recentPayments = $data['payments'] ?? [];
$lastPayment = $data['last_payment'] ?? null;
$cfg = $data['config'] ?? [];
$fMencion = trim((string)($data['mencion'] ?? ''));
$fCedula = trim((string)($data['cedula_q'] ?? ''));

$fmtCedula = static function (string $raw): string {
    $digits = preg_replace('/\D+/', '', $raw);
    return $digits !== '' ? number_format((int)$digits, 0, '', '.') : (trim($raw) !== '' ? trim($raw) : '—');
};

$fmtCodigoUnico = static function (array $row): string {
    if (!empty($row['codigo_unico_calc'])) {
        return (string)$row['codigo_unico_calc'];
    }
    $digits = preg_replace('/\D+/', '', (string)($row['cedula'] ?? ''));
    $prim2 = str_pad(substr($digits, 0, 2), 2, '0', STR_PAD_LEFT);
    $ult2 = strlen($digits) >= 2 ? substr($digits, -2) : str_pad($digits, 2, '0', STR_PAD_LEFT);
    $palabras = preg_split('/\s+/', trim((string)($row['nombres'] ?? '') . ' ' . (string)($row['apellidos'] ?? ''))) ?: [];
    $ini = '';
    foreach ($palabras as $p) {
        if ($p !== '') {
            $ini .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
        }
    }
    return $prim2 . $ini . $ult2;
};

$mostrarConstanciaInicial = ($lastPayment !== null);
$constancia = $lastPayment ?: (!empty($recentPayments) ? $recentPayments[0] : null);
?>

<style>
    @media print {
        .no-print, nav, aside, header, footer {
            display: none !important;
        }
        body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        #constanciaPagoImpresion {
            display: block !important;
            border: 1px solid #1e293b !important;
            box-shadow: none !important;
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
        }
    }
</style>

<div class="card no-print">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;">Gestión de Pagos y Cobros Estudiantiles</h3>
            <small style="color:#64748b;">Control de matrícula, mensualidades y aranceles institucionales por estudiante</small>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <a href="index.php?route=estudiantes" class="btn btn-secondary">Volver a Estudiantes</a>
        </div>
    </div>

    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>

    <!-- Filtro por Mención y Buscador por Cédula -->
    <form method="get" id="formBuscarPago" style="margin-bottom:18px;background:#f8fafc;padding:14px;border:1px solid #e2e8f0;border-radius:8px;">
        <input type="hidden" name="route" value="pagos">
        <div class="grid-3" style="align-items:end;">
            <div class="form-group" style="margin-bottom:0;">
                <label>Mención</label>
                <select name="mencion" id="filtroMencion" class="form-control" onchange="filtrarListaEstudiantes()">
                    <option value="">-- Todas las menciones --</option>
                    <?php foreach ($menciones as $m): ?>
                        <option value="<?= htmlspecialchars($m) ?>" <?= $fMencion === $m ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label>Buscar Estudiante por Cédula</label>
                <input
                    type="text"
                    name="cedula_q"
                    id="buscarCedula"
                    class="form-control"
                    value="<?= htmlspecialchars($fCedula) ?>"
                    placeholder="Ej: 30555666 o 30.555.666"
                    oninput="filtrarListaEstudiantes()"
                >
            </div>

            <div class="form-group" style="margin-bottom:0;display:flex;gap:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Buscar</button>
                <a href="index.php?route=pagos" class="btn btn-secondary">Limpiar</a>
            </div>
        </div>

        <div class="form-group" style="margin-top:12px;margin-bottom:0;">
            <label>Seleccionar Estudiante</label>
            <select name="student_id" id="selectorEstudiante" class="form-control" onchange="seleccionarEstudiante(this.value)">
                <option value="">-- Seleccione un estudiante --</option>
                <?php foreach ($estudiantes as $est): ?>
                    <?php
                    $mEst = trim((string)($est['mencion'] ?? ''));
                    $cedEst = (string)($est['cedula'] ?? '');
                    $cedDigitsEst = preg_replace('/\D+/', '', $cedEst);
                    $codEst = $fmtCodigoUnico($est);
                    $nomFull = trim((string)($est['nombres'] ?? '') . ' ' . (string)($est['apellidos'] ?? ''));
                    $isSel = $selectedStudent && ((int)$selectedStudent['id'] === (int)$est['id']);
                    ?>
                    <option
                        value="<?= (int)$est['id'] ?>"
                        data-mencion="<?= htmlspecialchars(mb_strtolower($mEst, 'UTF-8')) ?>"
                        data-cedula="<?= htmlspecialchars(mb_strtolower($cedEst, 'UTF-8')) ?>"
                        data-ceddigits="<?= htmlspecialchars($cedDigitsEst) ?>"
                        data-codigo="<?= htmlspecialchars(mb_strtolower($codEst, 'UTF-8')) ?>"
                        data-nombre="<?= htmlspecialchars(mb_strtolower($nomFull, 'UTF-8')) ?>"
                        <?= $isSel ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($fmtCedula($cedEst) . ' — ' . $nomFull . ' (' . $codEst . ')' . ($mEst !== '' ? ' [' . $mEst . ']' : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <!-- Formulario de Registro de Pago -->
    <form method="post" id="formRegistrarPago">
        <input type="hidden" name="form_action" value="create_payment">
        <input type="hidden" name="student_id" id="pago_student_id" value="<?= (int)($selectedStudent['id'] ?? 0) ?>">

        <?php
        $fotoSel = $selectedStudent['foto_data_uri'] ?? null;
        $cedSel = $selectedStudent ? $fmtCedula((string)($selectedStudent['cedula'] ?? '')) : '—';
        $codSel = $selectedStudent ? $fmtCodigoUnico($selectedStudent) : '—';
        $nomSel = $selectedStudent ? trim((string)($selectedStudent['nombres'] ?? '') . ' ' . (string)($selectedStudent['apellidos'] ?? '')) : 'Seleccione un estudiante';
        $nivSel = $selectedStudent ? trim((string)($selectedStudent['nivel_o_carrera'] ?? '') . ' ' . (string)($selectedStudent['mencion'] ?? '')) : '—';
        $iniSel = 'ES';
        if ($selectedStudent) {
            $tmpIni = '';
            foreach (array_slice(preg_split('/\s+/', $nomSel) ?: [], 0, 2) as $p) {
                if ($p !== '') {
                    $tmpIni .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
                }
            }
            if ($tmpIni !== '') $iniSel = $tmpIni;
        }
        ?>

        <!-- Tarjeta Resumen del Estudiante Seleccionado -->
        <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;padding:14px;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;margin-bottom:16px;">
            <div style="width:76px;height:90px;border-radius:8px;overflow:hidden;border:1px solid #94a3b8;background:#e2e8f0;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <?php if ($fotoSel): ?>
                    <img src="<?= htmlspecialchars($fotoSel) ?>" alt="Foto del estudiante" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <span style="font-weight:700;font-size:1.1rem;color:#1e3a8a;"><?= htmlspecialchars($iniSel) ?></span>
                <?php endif; ?>
            </div>

            <div style="flex:1;min-width:240px;line-height:1.55;">
                <div style="font-size:1.05rem;font-weight:700;color:#0f172a;"><?= htmlspecialchars($nomSel) ?></div>
                <div><strong>Cédula:</strong> <?= htmlspecialchars($cedSel) ?> | <strong>Código:</strong> <span class="badge"><?= htmlspecialchars($codSel) ?></span></div>
                <div><strong>Grado / Mención:</strong> <?= htmlspecialchars($nivSel !== '' ? $nivSel : '—') ?></div>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group">
                <label>Concepto a Pagar</label>
                <select name="concepto" id="pago_concepto" class="form-control" required onchange="sugerirMontoConcepto()">
                    <option value="Matrícula">Matrícula</option>
                    <option value="Mensualidad">Mensualidad</option>
                    <option value="Inscripción">Inscripción</option>
                    <option value="Arancel / Constancia">Arancel / Constancia</option>
                    <option value="Otro Cobro Institucional">Otro Cobro Institucional</option>
                </select>
            </div>

            <div class="form-group">
                <label>Monto a Pagar</label>
                <input type="number" step="0.01" min="0.01" name="monto" id="pago_monto" class="form-control" placeholder="Ej: 150.00" required>
            </div>

            <div class="form-group">
                <label>Tipo de Pago</label>
                <select name="tipo_pago" id="pago_tipo" class="form-control" required onchange="actualizarCampoReferencia()">
                    <option value="Efectivo">Efectivo</option>
                    <option value="Pago Móvil">Pago Móvil</option>
                    <option value="$ Divisa">$ Divisa</option>
                    <option value="Transferencia">Transferencia</option>
                </select>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-group" style="grid-column: span 2;">
                <label id="labelReferencia">Referencia Bancaria</label>
                <input
                    type="text"
                    name="referencia_bancaria"
                    id="pago_referencia"
                    class="form-control"
                    placeholder="Ingrese el número de referencia bancaria (Pago Móvil o Transferencia)"
                >
            </div>

            <div class="form-group">
                <label>Observación / Nota</label>
                <input type="text" name="observacion" id="pago_observacion" class="form-control" placeholder="Opcional">
            </div>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <button type="submit" class="btn btn-primary" <?= $selectedStudent ? '' : 'disabled' ?>>
                Registrar Pago
            </button>
        </div>
    </form>
</div>

<!-- Historial de Todos los Pagos Registrados -->
<div class="card no-print">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 style="margin:0;">Historial de Pagos Registrados</h3>
        <span class="badge">Total registros: <?= count($recentPayments) ?></span>
    </div>

    <div class="table-wrap">
        <table style="font-size:0.85rem;">
            <thead>
                <tr>
                    <th>Recibo</th>
                    <th>Fecha</th>
                    <th>Cédula</th>
                    <th>Código</th>
                    <th>Estudiante</th>
                    <th>Concepto</th>
                    <th>Tipo de Pago</th>
                    <th>Referencia</th>
                    <th>Monto</th>
                    <th>Constancia de Pago</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentPayments)): ?>
                    <tr>
                        <td colspan="10" style="text-align:center;padding:16px;">Aún no hay pagos registrados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentPayments as $p): ?>
                        <?php
                        $reciboFmt = '#' . str_pad((string)(int)$p['id'], 6, '0', STR_PAD_LEFT);
                        $fechaFmt = (string)($p['fecha_pago_fmt'] ?? $p['created_at'] ?? date('d/m/Y'));
                        $cedRowFmt = $fmtCedula((string)($p['cedula'] ?? ''));
                        $codRowFmt = (string)($p['codigo_unico'] ?? '');
                        $estRowFmt = trim((string)($p['nombres'] ?? '') . ' ' . (string)($p['apellidos'] ?? ''));
                        $concRowFmt = (string)($p['concepto'] ?? '');
                        $tipoRowFmt = (string)($p['tipo_pago'] ?? '');
                        $refRowFmt = trim((string)($p['referencia_bancaria'] ?? '')) !== '' ? trim((string)$p['referencia_bancaria']) : '—';
                        $montoFmt = number_format((float)($p['monto'] ?? 0), 2, ',', '.');
                        $obsRowFmt = trim((string)($p['observacion'] ?? ''));

                        $payloadConstancia = json_encode([
                            'recibo' => $reciboFmt,
                            'fecha' => $fechaFmt,
                            'estudiante' => $estRowFmt !== '' ? $estRowFmt : '—',
                            'cedula' => $cedRowFmt,
                            'codigo' => $codRowFmt,
                            'concepto' => $concRowFmt,
                            'tipo_pago' => $tipoRowFmt,
                            'referencia' => $refRowFmt,
                            'monto' => $montoFmt,
                            'observacion' => $obsRowFmt,
                        ], JSON_UNESCAPED_UNICODE);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($reciboFmt) ?></strong></td>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($fechaFmt) ?></td>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($cedRowFmt) ?></td>
                            <td><span class="badge"><?= htmlspecialchars($codRowFmt) ?></span></td>
                            <td><?= htmlspecialchars($estRowFmt !== '' ? $estRowFmt : '—') ?></td>
                            <td><?= htmlspecialchars($concRowFmt) ?></td>
                            <td><?= htmlspecialchars($tipoRowFmt) ?></td>
                            <td><?= htmlspecialchars($refRowFmt) ?></td>
                            <td style="white-space:nowrap;"><strong><?= htmlspecialchars($montoFmt) ?></strong></td>
                            <td style="white-space:nowrap;">
                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    style="padding:5px 9px;font-size:0.78rem;"
                                    onclick='verConstanciaFila(<?= htmlspecialchars((string)$payloadConstancia, ENT_QUOTES, 'UTF-8') ?>)'
                                >
                                    Ver Constancia
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    style="padding:5px 9px;font-size:0.78rem;"
                                    onclick='imprimirConstanciaFila(<?= htmlspecialchars((string)$payloadConstancia, ENT_QUOTES, 'UTF-8') ?>)'
                                >
                                    Imprimir Constancia
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Constancia de Pago: oculta hasta pulsar "Ver Constancia" o "Imprimir Constancia" -->
<?php
$cRecibo = $constancia ? ('#' . str_pad((string)(int)$constancia['id'], 6, '0', STR_PAD_LEFT)) : '#000000';
$cFecha = $constancia ? (string)($constancia['fecha_pago_fmt'] ?? date('d/m/Y')) : date('d/m/Y');
$cEstudiante = $constancia ? (trim((string)($constancia['nombres'] ?? '') . ' ' . (string)($constancia['apellidos'] ?? '')) ?: '—') : '—';
$cCedula = $constancia ? $fmtCedula((string)($constancia['cedula'] ?? '')) : '—';
$cCodigo = $constancia ? (string)($constancia['codigo_unico'] ?? '') : '—';
$cConcepto = $constancia ? (string)($constancia['concepto'] ?? '') : '—';
$cTipo = $constancia ? (string)($constancia['tipo_pago'] ?? '') : '—';
$cRef = ($constancia && trim((string)($constancia['referencia_bancaria'] ?? '')) !== '') ? trim((string)$constancia['referencia_bancaria']) : '—';
$cMonto = $constancia ? number_format((float)($constancia['monto'] ?? 0), 2, ',', '.') : '0,00';
$cObs = $constancia ? trim((string)($constancia['observacion'] ?? '')) : '';
?>
<div id="constanciaPagoImpresion" class="card" style="max-width:820px;margin:18px auto;border:1.5px solid #1e3a8a;display:none;">
    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #1e3a8a;padding-bottom:10px;margin-bottom:14px;">
        <div style="display:flex;gap:10px;align-items:center;">
            <img src="../<?= htmlspecialchars($cfg['logo_url'] ?? 'img_sistema/logo-institucion.png') ?>" alt="Logo" style="width:48px;height:48px;object-fit:contain;">
            <div>
                <h3 style="margin:0;"><?= htmlspecialchars($cfg['nombre_institucion'] ?? 'SIGA-EDU') ?></h3>
                <small>RIF/Código: <?= htmlspecialchars($cfg['rif_codigo'] ?? '') ?></small>
            </div>
        </div>
        <div style="text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:4px;">
            <div>
                <strong>CONSTANCIA DE PAGO</strong><br>
                <small>Recibo Nº: <strong id="c_recibo"><?= htmlspecialchars($cRecibo) ?></strong></small><br>
                <small>Fecha: <span id="c_fecha"><?= htmlspecialchars($cFecha) ?></span></small>
            </div>
            <button type="button" class="no-print btn btn-secondary" style="padding:3px 8px;font-size:0.75rem;" onclick="ocultarConstancia()">
                Cerrar Constancia
            </button>
        </div>
    </div>

    <table style="width:100%;border-collapse:collapse;font-size:0.9rem;margin-bottom:24px;">
        <tr>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Estudiante:</strong></td>
            <td id="c_estudiante" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cEstudiante) ?></td>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Cédula:</strong></td>
            <td id="c_cedula" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cCedula) ?></td>
        </tr>
        <tr>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Código Único:</strong></td>
            <td id="c_codigo" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cCodigo) ?></td>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Concepto:</strong></td>
            <td id="c_concepto" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cConcepto) ?></td>
        </tr>
        <tr>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Tipo de Pago:</strong></td>
            <td id="c_tipo" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cTipo) ?></td>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Referencia Bancaria:</strong></td>
            <td id="c_referencia" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cRef) ?></td>
        </tr>
        <tr>
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Monto Pagado:</strong></td>
            <td colspan="3" style="padding:7px;border:1px solid #cbd5e1;font-size:1rem;"><strong id="c_monto"><?= htmlspecialchars($cMonto) ?></strong></td>
        </tr>
        <tr id="c_obs_row" style="<?= $cObs !== '' ? '' : 'display:none;' ?>">
            <td style="padding:7px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Observación:</strong></td>
            <td colspan="3" id="c_observacion" style="padding:7px;border:1px solid #cbd5e1;"><?= htmlspecialchars($cObs) ?></td>
        </tr>
    </table>

    <div style="margin-top:34px;display:flex;justify-content:space-around;text-align:center;font-size:0.85rem;">
        <div>______________________________<br>Administración / Caja</div>
        <div>______________________________<br>Sello Institucional</div>
    </div>
</div>

<script>
function filtrarListaEstudiantes() {
    const men = (document.getElementById('filtroMencion')?.value || '').trim().toLowerCase();
    const qRaw = (document.getElementById('buscarCedula')?.value || '').trim().toLowerCase();
    const qDigits = qRaw.replace(/\D+/g, '');
    const sel = document.getElementById('selectorEstudiante');
    if (!sel) return;

    Array.from(sel.options).forEach((opt, idx) => {
        if (idx === 0) {
            opt.hidden = false;
            return;
        }
        const oMen = opt.dataset.mencion || '';
        const oCed = opt.dataset.cedula || '';
        const oDig = opt.dataset.ceddigits || '';
        const oCod = opt.dataset.codigo || '';
        const oNom = opt.dataset.nombre || '';

        const matchMen = !men || oMen === men;
        const matchQ = !qRaw ||
            oCed.includes(qRaw) ||
            (qDigits && oDig.includes(qDigits)) ||
            oCod.includes(qRaw) ||
            oNom.includes(qRaw);

        opt.hidden = !(matchMen && matchQ);
    });
}

function seleccionarEstudiante(studentId) {
    if (!studentId) return;
    const men = encodeURIComponent(document.getElementById('filtroMencion')?.value || '');
    const cedQ = encodeURIComponent(document.getElementById('buscarCedula')?.value || '');
    window.location.href = `index.php?route=pagos&student_id=${encodeURIComponent(studentId)}&mencion=${men}&cedula_q=${cedQ}`;
}

function actualizarCampoReferencia() {
    const tipo = document.getElementById('pago_tipo')?.value || '';
    const refInput = document.getElementById('pago_referencia');
    const lblRef = document.getElementById('labelReferencia');
    if (!refInput || !lblRef) return;

    const requiereRef = (tipo === 'Pago Móvil' || tipo === 'Transferencia');
    refInput.required = requiereRef;
    lblRef.textContent = requiereRef ? 'Referencia Bancaria (Obligatoria)' : 'Referencia Bancaria';
    refInput.placeholder = requiereRef
        ? 'Ingrese el número de referencia del Pago Móvil o Transferencia'
        : 'Opcional para Efectivo o $ Divisa';
}

function sugerirMontoConcepto() {
    const concepto = document.getElementById('pago_concepto')?.value || '';
    const montoInput = document.getElementById('pago_monto');
    if (!montoInput || montoInput.value !== '') return;

    const sugerencias = {
        'Matrícula': '',
        'Mensualidad': '',
        'Inscripción': '',
        'Arancel / Constancia': '',
        'Otro Cobro Institucional': ''
    };
    if (Object.prototype.hasOwnProperty.call(sugerencias, concepto)) {
        montoInput.value = sugerencias[concepto];
    }
}

function cargarConstanciaEnVista(item) {
    const card = document.getElementById('constanciaPagoImpresion');
    if (!card || !item) return;

    card.style.display = 'block';
    document.getElementById('c_recibo').textContent = item.recibo || '#000000';
    document.getElementById('c_fecha').textContent = item.fecha || '';
    document.getElementById('c_estudiante').textContent = item.estudiante || '—';
    document.getElementById('c_cedula').textContent = item.cedula || '—';
    document.getElementById('c_codigo').textContent = item.codigo || '—';
    document.getElementById('c_concepto').textContent = item.concepto || '—';
    document.getElementById('c_tipo').textContent = item.tipo_pago || '—';
    document.getElementById('c_referencia').textContent = item.referencia || '—';
    document.getElementById('c_monto').textContent = item.monto || '0,00';

    const obsRow = document.getElementById('c_obs_row');
    const obsTd = document.getElementById('c_observacion');
    if (obsRow && obsTd) {
        if (item.observacion && item.observacion.trim() !== '') {
            obsTd.textContent = item.observacion;
            obsRow.style.display = '';
        } else {
            obsTd.textContent = '';
            obsRow.style.display = 'none';
        }
    }
}

function ocultarConstancia() {
    const card = document.getElementById('constanciaPagoImpresion');
    if (card) {
        card.style.display = 'none';
    }
}

function verConstanciaFila(item) {
    cargarConstanciaEnVista(item);
    const card = document.getElementById('constanciaPagoImpresion');
    if (card) {
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function imprimirConstanciaFila(item) {
    cargarConstanciaEnVista(item);
    window.print();
}

document.addEventListener('DOMContentLoaded', function () {
    filtrarListaEstudiantes();
    actualizarCampoReferencia();
    <?php if ($mostrarConstanciaInicial && $constancia): ?>
    const cardInicial = document.getElementById('constanciaPagoImpresion');
    if (cardInicial) {
        cardInicial.style.display = 'block';
    }
    <?php endif; ?>
});
</script>