<?php
// /opt/lampp/htdocs/siga-edu/modules/dashboard/views/dashboard_index.php
$stats = $data['stats'] ?? [];
$cfg = $data['config'] ?? [];
$user = $data['currentUser'] ?? [];

$estTotal = (int)($stats['estudiantes_total'] ?? 0);
$estMasc  = (int)($stats['estudiantes_masculinos'] ?? 0);
$estFem   = (int)($stats['estudiantes_femeninas'] ?? 0);
$estOtros = (int)($stats['estudiantes_otros'] ?? 0);
$profTot  = (int)($stats['profesores_total'] ?? 0);
$gradTot  = (int)($stats['grados_menciones_total'] ?? 0);
$obrTot   = (int)($stats['obreros_total'] ?? 0);
$persTot  = (int)($stats['personal_total'] ?? 0);
$ucTot    = (int)($stats['unidades_curriculares_total'] ?? 0);
$lapTot   = (int)($stats['lapsos_total'] ?? 0);
$califTot = (int)($stats['calificaciones_total'] ?? 0);
?>
<style>
.pastel-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 12px;
}
.pastel-card {
    border-radius: 13px;
    padding: 13px 15px;
    border: 1px solid rgba(15, 23, 42, 0.06);
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    transition: transform 0.14s ease, box-shadow 0.14s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 7px;
}
.pastel-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(15, 23, 42, 0.06);
}
.pastel-cielo    { background: #e0f2fe; color: #0c4a6e; }
.pastel-menta    { background: #dcfce7; color: #14532d; }
.pastel-lavanda  { background: #f3e8ff; color: #4c1d95; }
.pastel-durazno  { background: #ffedd5; color: #7c2d12; }
.pastel-rosa     { background: #fce7f3; color: #831843; }
.pastel-turquesa { background: #ccfbf1; color: #134e4a; }

.pastel-tag {
    display: inline-block;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.4px;
    text-transform: uppercase;
    padding: 3px 8px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.78);
    width: fit-content;
}
.pastel-num {
    font-size: 1.65rem;
    font-weight: 800;
    line-height: 1.1;
    margin: 2px 0;
}
.pastel-sub {
    font-size: 0.78rem;
    opacity: 0.9;
    line-height: 1.25;
}
.pastel-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 2px;
}
.pastel-pill {
    background: rgba(255, 255, 255, 0.82);
    border-radius: 8px;
    padding: 3px 7px;
    font-size: 0.73rem;
    font-weight: 700;
}
</style>

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
        <div>
            <h3 style="margin:0;font-size:1.15rem;">Dashboard en Tiempo Real — <?= htmlspecialchars($cfg['nombre_institucion'] ?? 'SIGA-EDU') ?></h3>
            <small style="color:#64748b;font-size:0.78rem;">Bienvenido, <?= htmlspecialchars(trim(($user['nombres'] ?? '') . ' ' . ($user['apellidos'] ?? ''))) ?> · <?= date('d/m/Y H:i') ?></small>
        </div>
        <div style="display:flex;gap:7px;flex-wrap:wrap;">
            <a href="index.php?route=estudiantes" class="btn btn-primary" style="padding:6px 11px;font-size:0.78rem;">+ Estudiante</a>
            <a href="index.php?route=grade_entry" class="btn btn-secondary" style="padding:6px 11px;font-size:0.78rem;">Cargar Notas</a>
        </div>
    </div>

    <div class="pastel-grid">
        <div class="pastel-card pastel-cielo">
            <div>
                <span class="pastel-tag">Estudiantes</span>
                <div class="pastel-num"><?= $estTotal ?></div>
                <div class="pastel-sub">Matrícula en tiempo real</div>
            </div>
            <div class="pastel-pills">
                <span class="pastel-pill">Masculinos: <?= $estMasc ?></span>
                <span class="pastel-pill">Femeninas: <?= $estFem ?></span>
                <?php if ($estOtros > 0): ?>
                    <span class="pastel-pill">Otros: <?= $estOtros ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="pastel-card pastel-menta">
            <div>
                <span class="pastel-tag">Profesores</span>
                <div class="pastel-num"><?= $profTot ?></div>
                <div class="pastel-sub">Docentes registrados</div>
            </div>
            <div class="pastel-pills">
                <span class="pastel-pill">Personal: <?= $persTot ?></span>
            </div>
        </div>

        <div class="pastel-card pastel-lavanda">
            <div>
                <span class="pastel-tag">Grados / Menciones</span>
                <div class="pastel-num"><?= $gradTot ?></div>
                <div class="pastel-sub">Grados, trayectos o menciones</div>
            </div>
            <div class="pastel-pills">
                <span class="pastel-pill">Materias: <?= $ucTot ?></span>
            </div>
        </div>

        <div class="pastel-card pastel-durazno">
            <div>
                <span class="pastel-tag">Personal Obrero</span>
                <div class="pastel-num"><?= $obrTot ?></div>
                <div class="pastel-sub">Mantenimiento y servicios</div>
            </div>
            <div class="pastel-pills">
                <span class="pastel-pill">Apoyo institucional</span>
            </div>
        </div>

        <div class="pastel-card pastel-rosa">
            <div>
                <span class="pastel-tag">Unidades Curriculares</span>
                <div class="pastel-num"><?= $ucTot ?></div>
                <div class="pastel-sub">Asignaturas activas</div>
            </div>
            <div class="pastel-pills">
                <span class="pastel-pill">Lapsos: <?= $lapTot ?></span>
            </div>
        </div>

        <div class="pastel-card pastel-turquesa">
            <div>
                <span class="pastel-tag">Calificaciones</span>
                <div class="pastel-num"><?= $califTot ?></div>
                <div class="pastel-sub">Notas registradas</div>
            </div>
            <div class="pastel-pills">
                <span class="pastel-pill">En vivo</span>
            </div>
        </div>
    </div>
</div>