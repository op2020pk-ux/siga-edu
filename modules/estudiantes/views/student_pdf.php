<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/views/student_pdf.php
$s = $data['student'] ?? null;
$cfg = $data['config'] ?? [];
$pdfRelPath = $data['pdf_saved_path'] ?? '';
$studentId = (int)($s['id'] ?? ($_GET['id'] ?? 0));
$cedulaLimpia = preg_replace('/\D/', '', (string)($s['cedula'] ?? ''));
$baseNombrePdf = 'SIGA-EDU-' . ($cedulaLimpia !== '' ? $cedulaLimpia : 'estudiante_' . $studentId);
$nombreArchivoPdf = $baseNombrePdf . '.pdf';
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
        .pdf-sheet {
            border: none !important;
            box-shadow: none !important;
            max-width: 100% !important;
            width: 100% !important;
        }
    }
</style>

<div class="no-print" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
    <div style="display:flex;gap:8px;align-items:center;">
        <?php if ($s): ?>
            <button type="button" id="btnImprimirGuardarPdf" onclick="imprimirYGuardarPdf()" class="btn btn-primary">
                Imprimir Ficha del Estudiante
            </button>
        <?php endif; ?>
        <a href="index.php?route=listatado" class="btn btn-secondary">Volver al Listado</a>
    </div>

    <div id="estadoGuardadoPdf" class="alert alert-success" style="margin:0;padding:6px 12px;font-size:0.85rem;<?= $pdfRelPath !== '' ? '' : 'display:none;' ?>">
        <?= $pdfRelPath !== '' ? 'PDF guardado en: <strong>' . htmlspecialchars($pdfRelPath) . '</strong>' : '' ?>
    </div>
</div>

<?php if (!$s): ?>
    <div class="alert alert-error">No se encontró el estudiante solicitado.</div>
<?php else: ?>
    <div class="card pdf-sheet" style="max-width:850px;margin:0 auto;border:1px solid #cbd5e1;">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #1e3a8a;padding-bottom:12px;margin-bottom:16px;">
            <div style="display:flex;gap:12px;align-items:center;">
                <img src="../<?= htmlspecialchars($cfg['logo_url'] ?? 'img_sistema/logo-institucion.png') ?>" alt="Logo" style="width:54px;height:54px;object-fit:contain;">
                <div>
                    <h3 style="margin:0;"><?= htmlspecialchars($cfg['nombre_institucion'] ?? 'Institución Educativa') ?></h3>
                    <small>RIF/Código: <?= htmlspecialchars($cfg['rif_codigo'] ?? '') ?></small>
                </div>
            </div>
            <div style="text-align:right;">
                <span class="badge">Código Único: <?= htmlspecialchars($s['codigo_unico_calc'] ?? '') ?></span><br>
                <small>Archivo: <strong><?= htmlspecialchars($nombreArchivoPdf) ?></strong></small><br>
                <small>Fecha de emisión: <?= date('d/m/Y') ?></small>
            </div>
        </div>

        <h3 style="text-align:center;margin:0 0 16px 0;color:#1e3a8a;">FICHA DE DATOS ESTUDIANTILES</h3>

        <div style="display:flex;gap:18px;align-items:flex-start;margin-bottom:16px;">
            <div style="width:115px;height:135px;border:1px solid #94a3b8;border-radius:8px;overflow:hidden;background:#f1f5f9;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <?php if (!empty($s['foto_data_uri'])): ?>
                    <img src="<?= htmlspecialchars($s['foto_data_uri']) ?>" alt="Foto" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <span style="font-weight:700;font-size:1.3rem;color:#1e3a8a;">SIN FOTO</span>
                <?php endif; ?>
            </div>

            <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Cédula:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['cedula_fmt'] ?? '') ?></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Código Único:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['codigo_unico_calc'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Nombres:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['nombres'] ?? '') ?></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Apellidos:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['apellidos'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Fecha Nacimiento:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['fecha_nac_fmt'] ?? '—') ?></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Edad / Género:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars(($s['edad_fmt'] ?? '—') . ' años / ' . ($s['genero_fmt'] ?? '—')) ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Fecha de Ingreso:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['fecha_ingreso_fmt'] ?? '—') ?></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Año Académico:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['anio_acad_fmt'] ?? '—') ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Grado / Mención:</strong></td>
                    <td colspan="3" style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars(trim(($s['nivel_o_carrera'] ?? '') . ' ' . ($s['mencion'] ?? ''))) ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Representante:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['representante_nombre'] ?? '—') ?></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Teléfono:</strong></td>
                    <td style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['telefono_fmt'] ?? '—') ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Dirección:</strong></td>
                    <td colspan="3" style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['direccion_fmt'] ?? '—') ?></td>
                </tr>
                <tr>
                    <td style="padding:6px;border:1px solid #cbd5e1;background:#f8fafc;"><strong>Observación:</strong></td>
                    <td colspan="3" style="padding:6px;border:1px solid #cbd5e1;"><?= htmlspecialchars($s['observacion_fmt'] ?? '—') ?></td>
                </tr>
            </table>
        </div>

        <div style="margin-top:34px;display:flex;justify-content:space-around;text-align:center;font-size:0.85rem;">
            <div>______________________________<br>Control de Estudios</div>
            <div>______________________________<br><?= htmlspecialchars($cfg['cargo_autoridad'] ?? 'Dirección') ?></div>
        </div>
    </div>

    <script>
    async function imprimirYGuardarPdf() {
        const btn = document.getElementById('btnImprimirGuardarPdf');
        const box = document.getElementById('estadoGuardadoPdf');
        const url = 'index.php?route=student_pdf&id=<?= $studentId ?>&ajax_save_pdf=1';
        const tituloOriginal = document.title;
        const nombrePdf = <?= json_encode($baseNombrePdf) ?>;

        if (btn) {
            btn.disabled = true;
        }

        try {
            const formData = new FormData();
            formData.append('form_action', 'save_student_pdf');
            formData.append('student_id', '<?= $studentId ?>');

            const resp = await fetch(url, {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();

            if (box && data && data.ok) {
                box.style.display = 'inline-block';
                box.innerHTML = 'Guardado automáticamente en: <strong>' + data.saved_path + '</strong>';
            }
        } catch (err) {
        } finally {
            document.title = nombrePdf;
            window.print();
            document.title = tituloOriginal;
            if (btn) {
                btn.disabled = false;
            }
        }
    }
    </script>
<?php endif; ?>