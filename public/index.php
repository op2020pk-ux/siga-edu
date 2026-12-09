<?php
// /opt/lampp/htdocs/siga-edu/public/index.php
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Rbac.php';
require_once __DIR__ . '/../core/QrCodeService.php';
require_once __DIR__ . '/../core/PdfGenerator.php';

require_once __DIR__ . '/../modules/auth/controllers/AuthController.php';
require_once __DIR__ . '/../modules/auth/controllers/AccountApprovalController.php';
require_once __DIR__ . '/../modules/dashboard/controllers/DashboardController.php';
require_once __DIR__ . '/../modules/roles/controllers/RoleController.php';
require_once __DIR__ . '/../modules/personal/controllers/StaffController.php';
require_once __DIR__ . '/../modules/estudiantes/controllers/StudentController.php';
require_once __DIR__ . '/../modules/estudiantes/controllers/PagosController.php';
require_once __DIR__ . '/../modules/calificaciones/controllers/GradeController.php';
require_once __DIR__ . '/../modules/calificaciones/controllers/AcademicReportController.php';
require_once __DIR__ . '/../modules/constancias/controllers/CertificateController.php';
require_once __DIR__ . '/../modules/carnets/controllers/IdCardController.php';
require_once __DIR__ . '/../modules/configuracion/controllers/SettingsController.php';
require_once __DIR__ . '/../modules/desarrollador/controllers/DeveloperController.php';

$dbCfg = require __DIR__ . '/../config/database.php';
$appCfg = require __DIR__ . '/../config/app.php';
$authRules = require __DIR__ . '/../config/auth_rules.php';

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $dbCfg['host'], $dbCfg['port'], $dbCfg['dbname'], $dbCfg['charset']);
$pdo = new PDO($dsn, $dbCfg['username'], $dbCfg['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

Auth::startSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'entrar_portada') {
    $_SESSION['portada_vista'] = 1;
    header('Location: index.php?route=login');
    exit;
}

$route = $_GET['route'] ?? null;

if ($route === 'logout') {
    Auth::logout();
    unset($_SESSION['portada_vista']);
    header('Location: index.php?route=login');
    exit;
}

$currentUser = Auth::user();
$publicRoutes = ['login', 'register'];

if (!$currentUser) {
    $route = in_array($route, $publicRoutes, true) ? $route : 'login';
} elseif ($route === null || $route === '') {
    $route = 'dashboard';
}

$viewFile = null;
$data = [];

switch ($route) {
    case 'login':
        $data = AuthController::login($pdo);
        $viewFile = __DIR__ . '/../modules/auth/views/login.php';
        break;
    case 'register':
        $data = AuthController::register($pdo, $authRules);
        $viewFile = __DIR__ . '/../modules/auth/views/register.php';
        break;
    case 'dashboard':
        $data = DashboardController::index($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/dashboard/views/dashboard_index.php';
        break;
    case 'pending_approvals':
        $data = AccountApprovalController::handle($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/auth/views/pending_approvals.php';
        break;
    case 'roles':
        $data = RoleController::listRoles($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/roles/views/roles_list.php';
        break;
    case 'role_permissions':
        $data = RoleController::permissions($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/roles/views/role_permissions.php';
        break;
    case 'staff':
        $data = StaffController::index($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/personal/views/staff_index.php';
        break;
    case 'staff_form':
        $data = StaffController::create($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/personal/views/staff_form.php';
        break;
    case 'staff_profile':
        $data = StaffController::profile($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/personal/views/staff_profile.php';
        break;
    case 'estudiantes':
        $data = StudentController::index($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/estudiantes/views/students_list.php';
        break;
    case 'student_record':
        $data = StudentController::record($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/estudiantes/views/student_record.php';
        break;
    case 'listatado':
        $data = StudentController::listatado($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/estudiantes/views/listatado.php';
        break;
    case 'student_pdf':
        $data = StudentController::studentPdf($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/estudiantes/views/student_pdf.php';
        break;
    case 'pagos':
        $data = PagosController::index($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/estudiantes/views/pagos.php';
        break;
    case 'grade_entry':
        $data = GradeController::entry($pdo, $currentUser, 'grade_entry');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/grade_entry.php';
        break;
    case 'plan_evaluacion':
        $data = GradeController::entry($pdo, $currentUser, 'plan_evaluacion');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/plan_evaluacion.php';
        break;
    case 'ultimas_calificaciones':
        $data = GradeController::entry($pdo, $currentUser, 'ultimas_calificaciones');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/ultimas_calificaciones.php';
        break;
    case 'lapsos_cortes':
        $data = GradeController::entry($pdo, $currentUser, 'lapsos_cortes');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/lapsos_cortes.php';
        break;
    case 'unidades_curriculares':
        $data = GradeController::entry($pdo, $currentUser, 'unidades_curriculares');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/unidades_curriculares.php';
        break;
    case 'grade_progress':
        $data = GradeController::progress($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/calificaciones/views/grade_progress.php';
        break;
    case 'boleta_escolar':
        $data = AcademicReportController::buildReportData($pdo, $currentUser, 'boleta_escolar');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/boleta_escolar.php';
        break;
    case 'control_estudio':
        $data = AcademicReportController::buildReportData($pdo, $currentUser, 'control_estudio_univ');
        $viewFile = __DIR__ . '/../modules/calificaciones/views/control_estudio.php';
        break;
    case 'certificate_request':
        $data = CertificateController::requestCertificate($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/constancias/views/certificate_request.php';
        break;
    case 'certificate_print':
        $data = CertificateController::printCertificate($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/constancias/views/certificate_print.php';
        break;
    case 'idcard_search':
        $data = IdCardController::searchAndGenerate($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/carnets/views/idcard_search.php';
        break;
    case 'settings':
        $data = SettingsController::index($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/configuracion/views/settings_index.php';
        break;
    case 'developer':
        $data = DeveloperController::info($pdo, $currentUser);
        $viewFile = __DIR__ . '/../modules/desarrollador/views/developer_info.php';
        break;
    default:
        if ($currentUser) {
            $data = DashboardController::index($pdo, $currentUser);
            $viewFile = __DIR__ . '/../modules/dashboard/views/dashboard_index.php';
        } else {
            $data = AuthController::login($pdo);
            $viewFile = __DIR__ . '/../modules/auth/views/login.php';
        }
        break;
}

$sysConfig = $pdo->query("SELECT nombre_institucion, logo_url, modo_sistema, sector FROM configuracion_sistema WHERE id = 1")->fetch(PDO::FETCH_ASSOC);

$portadaInicio = SettingsController::getPortadaConfig();
$tienePortada = !empty($portadaInicio['enabled']) && !empty($portadaInicio['image_url']);
if ($route === 'login' && $tienePortada) {
    $data['portada_img'] = $portadaInicio['image_url'];
}
$mostrarPortada = ($route === 'login') && empty($_SESSION['portada_vista']) && $tienePortada;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGA-EDU | Gestión Académica y Administrativa</title>
    <link rel="stylesheet" href="assets/css/siga-edu.css">
</head>
<body>
<?php if ($mostrarPortada): ?>
<div id="pantalla-inicio-siga" style="position:fixed;inset:0;width:100vw;height:100vh;z-index:9999;background:#0f172a;display:flex;align-items:flex-end;justify-content:center;padding:28px;">
    <img src="../<?= htmlspecialchars($portadaInicio['image_url']) ?>" alt="Portada del Sistema" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:-1;">
    <form method="post" style="position:relative;z-index:2;">
        <input type="hidden" name="form_action" value="entrar_portada">
        <button type="submit" class="btn btn-primary" style="padding:12px 26px;font-size:1rem;box-shadow:0 6px 20px rgba(0,0,0,0.35);">Entrar al Sistema</button>
    </form>
</div>
<?php endif; ?>

<div class="app-shell">
    <?php if ($currentUser): ?>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="../<?= htmlspecialchars($sysConfig['logo_url'] ?? 'img_sistema/logo-institucion.png') ?>" alt="Logo">
            <div>
                <h2>SIGA-EDU</h2>
                <small><?= strtoupper(htmlspecialchars($sysConfig['modo_sistema'] ?? 'ESCUELA')) ?> · <?= strtoupper(htmlspecialchars($sysConfig['sector'] ?? 'PRIVADO')) ?></small>
            </div>
        </div>
        <ul class="nav-list">
            <li><a class="nav-link <?= ($route ?? '') === 'dashboard' ? 'active' : '' ?>" href="index.php?route=dashboard">Dashboard</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'estudiantes' ? 'active' : '' ?>" href="index.php?route=estudiantes">Estudiantes</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'listatado' ? 'active' : '' ?>" href="index.php?route=listatado" style="padding-left:24px;font-size:0.92em;">↳ Ver Registros (Listado)</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'pagos' ? 'active' : '' ?>" href="index.php?route=pagos" style="padding-left:24px;font-size:0.92em;">↳ Pagos y Cobros</a></li>
            <li><a class="nav-link <?= $route === 'staff' ? 'active' : '' ?>" href="index.php?route=staff">Personal y Servicio</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'grade_entry' ? 'active' : '' ?>" href="index.php?route=grade_entry">Cargar Notas</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'plan_evaluacion' ? 'active' : '' ?>" href="index.php?route=plan_evaluacion" style="padding-left:24px;font-size:0.92em;">↳ Plan de Evaluación</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'ultimas_calificaciones' ? 'active' : '' ?>" href="index.php?route=ultimas_calificaciones" style="padding-left:24px;font-size:0.92em;">↳ Últimas Calificaciones</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'lapsos_cortes' ? 'active' : '' ?>" href="index.php?route=lapsos_cortes" style="padding-left:24px;font-size:0.92em;">↳ Lapsos / Cortes</a></li>
            <li><a class="nav-link <?= ($route ?? '') === 'unidades_curriculares' ? 'active' : '' ?>" href="index.php?route=unidades_curriculares" style="padding-left:24px;font-size:0.92em;">↳ Unidades Curriculares</a></li>
            <li><a class="nav-link <?= $route === 'grade_progress' ? 'active' : '' ?>" href="index.php?route=grade_progress">Avance / Boleta / Control</a></li>
            <li><a class="nav-link <?= $route === 'certificate_request' ? 'active' : '' ?>" href="index.php?route=certificate_request">Constancias de Estudio</a></li>
            <li><a class="nav-link <?= $route === 'idcard_search' ? 'active' : '' ?>" href="index.php?route=idcard_search">Carnets (Frente / Reverso)</a></li>
            <li><a class="nav-link <?= $route === 'pending_approvals' ? 'active' : '' ?>" href="index.php?route=pending_approvals">Aprobar Cuentas</a></li>
            <li><a class="nav-link <?= $route === 'roles' ? 'active' : '' ?>" href="index.php?route=roles">Roles y Permisos</a></li>
            <li><a class="nav-link <?= $route === 'settings' ? 'active' : '' ?>" href="index.php?route=settings">Configuración</a></li>
            <li><a class="nav-link <?= $route === 'developer' ? 'active' : '' ?>" href="index.php?route=developer">Desarrollador</a></li>
        </ul>
    </aside>
    <?php endif; ?>

    <div class="main-area">
        <header class="topbar">
            <div><strong><?= htmlspecialchars($sysConfig['nombre_institucion'] ?? 'SIGA-EDU') ?></strong></div>
            <?php if ($currentUser): ?>
                <div style="display:flex;gap:12px;align-items:center;font-size:0.88rem;">
                    <span><?= htmlspecialchars($currentUser['nombres'] . ' ' . $currentUser['apellidos']) ?> (<em><?= htmlspecialchars($currentUser['nombre_rol'] ?? '') ?></em>)</span>
                    <a class="btn btn-danger" href="index.php?route=logout">Salir</a>
                </div>
            <?php endif; ?>
        </header>
        <main class="content">
            <?php if ($viewFile && file_exists($viewFile)) { include $viewFile; } ?>
        </main>
    </div>
</div>
</body>
</html>