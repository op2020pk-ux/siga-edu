<?php
// /opt/lampp/htdocs/siga-edu/modules/estudiantes/views/listatado.php
$students = $data['students'] ?? [];
$filtros = $data['filtros'] ?? [];
$opciones = $data['opciones'] ?? ['anios' => [], 'menciones' => [], 'grados' => []];
$editStudent = $data['edit_student'] ?? null;

$formatearCedula = static function (string $raw): string {
    $digits = preg_replace('/\D/', '', $raw);
    if ($digits === '') {
        return trim($raw) !== '' ? trim($raw) : '—';
    }
    return number_format((int)$digits, 0, '', '.');
};

$generarCodigoUnico = static function (string $cedulaRaw, string $nombresRaw, string $apellidosRaw): string {
    $digits = preg_replace('/\D/', '', $cedulaRaw);
    $prim2 = str_pad(substr($digits, 0, 2), 2, '0', STR_PAD_LEFT);
    $ult2 = strlen($digits) >= 2 ? substr($digits, -2) : str_pad($digits, 2, '0', STR_PAD_LEFT);

    $iniciales = '';
    $palabras = preg_split('/\s+/', trim($nombresRaw . ' ' . $apellidosRaw)) ?: [];
    foreach ($palabras as $p) {
        if ($p !== '') {
            $iniciales .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
        }
    }

    return $prim2 . $iniciales . $ult2;
};

$formatearFecha = static function (string $raw): string {
    $raw = trim($raw);
    if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
        return '—';
    }
    try {
        return (new DateTime($raw))->format('d/m/Y');
    } catch (Throwable $e) {
        return $raw;
    }
};

$calcularEdad = static function (array $row): string {
    $fechaNac = trim((string)($row['fecha_nacimiento'] ?? $row['usuario_fecha_nacimiento'] ?? ''));
    if ($fechaNac !== '' && !str_starts_with($fechaNac, '0000-00-00')) {
        try {
            $nac = new DateTime($fechaNac);
            $hoy = new DateTime('today');
            if ($nac <= $hoy) {
                return (string)$nac->diff($hoy)->y;
            }
        } catch (Throwable $e) {
        }
    }
    foreach (['edad', 'usuario_edad'] as $col) {
        if (isset($row[$col]) && $row[$col] !== '' && is_numeric($row[$col]) && (int)$row[$col] > 0) {
            return (string)(int)$row[$col];
        }
    }
    return '—';
};

$formatearGenero = static function (string $raw): string {
    $g = mb_strtoupper(trim($raw), 'UTF-8');
    if ($g === 'M' || str_starts_with($g, 'MASC')) {
        return 'MASCULINO';
    }
    if ($g === 'F' || str_starts_with($g, 'FEM') || str_starts_with($g, 'FIM')) {
        return 'FEMENINA';
    }
    return $g !== '' ? $g : '—';
};

$formatearTelefono = static function (string $raw): string {
    $digits = preg_replace('/\D/', '', $raw);
    if (strlen($digits) === 11) {
        return substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7, 2) . '-' . substr($digits, 9, 2);
    }
    if (strlen($digits) === 10) {
        $digits = '0' . $digits;
        return substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7, 2) . '-' . substr($digits, 9, 2);
    }
    return trim($raw) !== '' ? trim($raw) : '—';
};

$formatearAnioAcademico = static function (string $raw): string {
    $raw = trim($raw);
    if ($raw === '') {
        return '—';
    }
    if (preg_match('/(\d{4})\s*-\s*(\d{4})/', $raw, $m)) {
        return $m[1] . ' - ' . $m[2];
    }
    return $raw;
};
?>

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0;">Listado General de Estudiantes</h3>
            <small style="color:#64748b;">Historial completo de estudiantes registrados desde el primer día</small>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <span class="badge">Total mostrados: <?= count($students) ?></span>
            <a href="index.php?route=estudiantes" class="btn btn-secondary">Ir a Expedientes</a>
        </div>
    </div>

    <?php if (!empty($data['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($data['error']) ?></div>
    <?php endif; ?>

    <!-- Buscador y Filtros por Año / Mención / Grado -->
    <form method="get" style="margin-bottom:16px;background:#f8fafc;padding:12px;border:1px solid #e2e8f0;border-radius:8px;">
        <input type="hidden" name="route" value="listatado">

        <div class="grid-3" style="margin-bottom:10px;">
            <div class="form-group" style="margin-bottom:0;">
                <label>Año Académico</label>
                <select name="anio" class="form-control">
                    <option value="">-- Todos los años --</option>
                    <?php foreach ($opciones['anios'] as $opAnio): ?>
                        <option value="<?= htmlspecialchars($opAnio) ?>" <?= ($filtros['anio'] ?? '') === $opAnio ? 'selected' : '' ?>>
                            <?= htmlspecialchars($formatearAnioAcademico($opAnio)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label>Mención</label>
                <select name="mencion" class="form-control">
                    <option value="">-- Todas las menciones --</option>
                    <?php foreach ($opciones['menciones'] as $opMencion): ?>
                        <option value="<?= htmlspecialchars($opMencion) ?>" <?= ($filtros['mencion'] ?? '') === $opMencion ? 'selected' : '' ?>>
                            <?= htmlspecialchars($opMencion) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label>Grado / Año</label>
                <select name="grado" class="form-control">
                    <option value="">-- Todos los grados --</option>
                    <?php foreach ($opciones['grados'] as $opGrado): ?>
                        <option value="<?= htmlspecialchars($opGrado) ?>" <?= ($filtros['grado'] ?? '') === $opGrado ? 'selected' : '' ?>>
                            <?= htmlspecialchars($opGrado) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input
                type="text"
                name="q"
                class="form-control"
                style="flex:1;min-width:250px;"
                value="<?= htmlspecialchars($filtros['q'] ?? '') ?>"
                placeholder="Buscar por Cédula, Código Único (ej: 20OAPM20), Nombre o Apellido..."
            >
            <button type="submit" class="btn btn-primary">Filtrar / Buscar</button>
            <a href="index.php?route=listatado" class="btn btn-secondary">Limpiar</a>
        </div>
    </form>

    <!-- Formulario rápido de edición en línea cuando se pulsa "Editar" en una fila -->
    <?php if ($editStudent): ?>
        <div style="margin-bottom:18px;padding:14px;border:1.5px solid #0f766e;border-radius:8px;background:#f0fdfa;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h4 style="margin:0;color:#0f766e;">Editar Datos del Estudiante #<?= str_pad((string)(int)$editStudent['id'], 5, '0', STR_PAD_LEFT) ?></h4>
                <a href="index.php?route=listatado" class="btn btn-secondary" style="padding:4px 10px;font-size:0.8rem;">Cerrar Edición</a>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="form_action" value="quick_update_listatado">
                <input type="hidden" name="student_id" value="<?= (int)$editStudent['id'] ?>">

                <div class="grid-3">
                    <div class="form-group">
                        <label>Cédula</label>
                        <input type="text" name="cedula" class="form-control" value="<?= htmlspecialchars((string)$editStudent['cedula']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Nombres</label>
                        <input type="text" name="nombres" class="form-control" value="<?= htmlspecialchars((string)$editStudent['nombres']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Apellidos</label>
                        <input type="text" name="apellidos" class="form-control" value="<?= htmlspecialchars((string)$editStudent['apellidos']) ?>" required>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label>Fecha de Nacimiento</label>
                        <input type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars((string)($editStudent['fecha_nacimiento'] ?? $editStudent['usuario_fecha_nacimiento'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Género</label>
                        <?php $genActual = mb_strtoupper(trim((string)($editStudent['genero'] ?? $editStudent['sexo'] ?? '')), 'UTF-8'); ?>
                        <select name="genero" class="form-control">
                            <option value="">-- Seleccionar --</option>
                            <option value="MASCULINO" <?= str_starts_with($genActual, 'MASC') || $genActual === 'M' ? 'selected' : '' ?>>MASCULINO</option>
                            <option value="FEMENINA" <?= str_starts_with($genActual, 'FEM') || str_starts_with($genActual, 'FIM') || $genActual === 'F' ? 'selected' : '' ?>>FEMENINA</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha de Ingreso</label>
                        <input type="date" name="fecha_ingreso" class="form-control" value="<?= htmlspecialchars(substr((string)($editStudent['fecha_ingreso'] ?? $editStudent['created_at'] ?? ''), 0, 10)) ?>">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label>Año Académico (Ej: 2026 - 2027)</label>
                        <input type="text" name="anio_escolar" class="form-control" value="<?= htmlspecialchars((string)($editStudent['periodo_nombre'] ?? $editStudent['anio_escolar'] ?? $editStudent['ano_escolar'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Mención</label>
                        <input type="text" name="mencion" class="form-control" value="<?= htmlspecialchars((string)($editStudent['mencion'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Grado / Año</label>
                        <input type="text" name="nivel_o_carrera" class="form-control" value="<?= htmlspecialchars((string)($editStudent['nivel_o_carrera'] ?? '')) ?>">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label>Representante</label>
                        <input type="text" name="representante_nombre" class="form-control" value="<?= htmlspecialchars((string)($editStudent['representante_nombre'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Teléfono (0000-000-00-00)</label>
                        <input type="text" name="representante_telefono" class="form-control" value="<?= htmlspecialchars((string)($editStudent['representante_telefono'] ?? $editStudent['telefono'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Foto del Estudiante</label>
                        <input type="file" name="foto" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label>Dirección Actual</label>
                        <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars((string)($editStudent['direccion'] ?? $editStudent['usuario_direccion'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Observación</label>
                        <input type="text" name="observacion" class="form-control" value="<?= htmlspecialchars((string)($editStudent['observacion'] ?? $editStudent['observaciones'] ?? $editStudent['condiciones_medicas'] ?? '')) ?>">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end;">
                        <button type="submit" class="btn btn-primary" style="width:100%;">Guardar Cambios</button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Tabla General -->
    <div class="table-wrap">
        <table style="font-size:0.83rem;">
            <thead>
                <tr>
                    <th>Nº</th>
                    <th>CODIGO UNICO</th>
                    <th>IMG</th>
                    <th>CEDULA</th>
                    <th>NOMBRE</th>
                    <th>APELLIDO</th>
                    <th>FECHA DE NACIMIENTO</th>
                    <th>EDAD</th>
                    <th>GENERO</th>
                    <th>FECHA DE INGRESO</th>
                    <th>AÑO ACADEMICO</th>
                    <th>REPRESENTANTE</th>
                    <th>TELEFONO</th>
                    <th>DIRECCION</th>
                    <th>OBSERVACION</th>
                    <th>ACCIONES</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="16" style="text-align:center;padding:18px;">No se encontraron estudiantes con los criterios seleccionados.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $idx => $s): ?>
                        <?php
                        $numeroCorrelativo = str_pad((string)($idx + 1), 5, '0', STR_PAD_LEFT);
                        $cedulaRaw = (string)($s['cedula'] ?? '');
                        $nombresRaw = (string)($s['nombres'] ?? '');
                        $apellidosRaw = (string)($s['apellidos'] ?? '');

                        $codigoUnico = trim((string)($s['codigo_unico'] ?? ''));
                        if ($codigoUnico === '') {
                            $codigoUnico = $generarCodigoUnico($cedulaRaw, $nombresRaw, $apellidosRaw);
                        }

                        $cedulaFmt = $formatearCedula($cedulaRaw);
                        $fechaNacFmt = $formatearFecha((string)($s['fecha_nacimiento'] ?? $s['usuario_fecha_nacimiento'] ?? ''));
                        $edadFmt = $calcularEdad($s);
                        $generoFmt = $formatearGenero((string)($s['genero'] ?? $s['sexo'] ?? ''));
                        $fechaIngresoFmt = $formatearFecha((string)($s['fecha_ingreso'] ?? $s['created_at'] ?? ''));
                        $anioAcadFmt = $formatearAnioAcademico((string)($s['periodo_nombre'] ?? $s['anio_escolar'] ?? $s['ano_escolar'] ?? ''));
                        $representanteFmt = trim((string)($s['representante_nombre'] ?? ''));
                        $telefonoFmt = $formatearTelefono((string)($s['representante_telefono'] ?? $s['telefono'] ?? $s['usuario_telefono'] ?? ''));
                        $direccionFmt = trim((string)($s['direccion'] ?? $s['usuario_direccion'] ?? ''));
                        $observacionFmt = trim((string)($s['observacion'] ?? $s['observaciones'] ?? $s['condiciones_medicas'] ?? ''));
                        $fotoUri = $s['foto_data_uri'] ?? null;

                        $iniciales = '';
                        foreach (array_slice(preg_split('/\s+/', trim($nombresRaw . ' ' . $apellidosRaw)) ?: [], 0, 2) as $parte) {
                            if ($parte !== '') {
                                $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1, 'UTF-8'), 'UTF-8');
                            }
                        }
                        if ($iniciales === '') {
                            $iniciales = 'ES';
                        }
                        ?>
                        <tr>
                            <td><strong><?= $numeroCorrelativo ?></strong></td>
                            <td><span class="badge"><?= htmlspecialchars($codigoUnico) ?></span></td>
                            <td>
                                <div style="width:38px;height:44px;border-radius:6px;overflow:hidden;border:1px solid #cbd5e1;background:#e2e8f0;display:flex;align-items:center;justify-content:center;">
                                    <?php if ($fotoUri): ?>
                                        <img src="<?= htmlspecialchars($fotoUri) ?>" alt="Foto" style="width:100%;height:100%;object-fit:cover;">
                                    <?php else: ?>
                                        <span style="font-weight:700;font-size:0.75rem;color:#1e3a8a;"><?= htmlspecialchars($iniciales) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="white-space:nowrap;"><strong><?= htmlspecialchars($cedulaFmt) ?></strong></td>
                            <td><?= htmlspecialchars($nombresRaw !== '' ? $nombresRaw : '—') ?></td>
                            <td><?= htmlspecialchars($apellidosRaw !== '' ? $apellidosRaw : '—') ?></td>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($fechaNacFmt) ?></td>
                            <td style="text-align:center;"><?= htmlspecialchars($edadFmt) ?></td>
                            <td><?= htmlspecialchars($generoFmt) ?></td>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($fechaIngresoFmt) ?></td>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($anioAcadFmt) ?></td>
                            <td><?= htmlspecialchars($representanteFmt !== '' ? $representanteFmt : '—') ?></td>
                            <td style="white-space:nowrap;"><?= htmlspecialchars($telefonoFmt) ?></td>
                            <td style="min-width:150px;"><?= htmlspecialchars($direccionFmt !== '' ? $direccionFmt : '—') ?></td>
                            <td style="min-width:140px;"><?= htmlspecialchars($observacionFmt !== '' ? $observacionFmt : '—') ?></td>
                            <td style="white-space:nowrap;">
                                <a href="index.php?route=student_pdf&id=<?= (int)$s['id'] ?>" target="_blank" class="btn btn-primary" style="padding:5px 9px;font-size:0.78rem;">Ver PDF</a>
                                <a href="index.php?route=listatado&edit_id=<?= (int)$s['id'] ?>" class="btn btn-secondary" style="padding:5px 9px;font-size:0.78rem;background:#0f766e;color:#fff;">Editar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>