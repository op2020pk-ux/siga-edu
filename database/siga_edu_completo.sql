-- ============================================================================
-- SIGA-EDU - BASE DE DATOS UNIFICADA (ESQUEMA + DATOS SEMILLA)
-- Ruta del proyecto: /opt/lampp/htdocs/siga-edu
-- Compatible con MySQL / MariaDB en LAMPP
-- ============================================================================

CREATE DATABASE IF NOT EXISTS siga_edu
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE siga_edu;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. ROLES Y PERMISOS (RBAC)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(255) DEFAULT NULL,
    nivel_acceso INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modulo VARCHAR(60) NOT NULL,
    accion ENUM('ver','crear','editar','eliminar','aprobar','imprimir') NOT NULL,
    codigo_permiso VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rol_permiso (
    rol_id INT NOT NULL,
    permiso_id INT NOT NULL,
    PRIMARY KEY (rol_id, permiso_id),
    CONSTRAINT fk_rp_rol FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. USUARIOS (CON FLUJO DE APROBACIÓN Y VÍNCULO INSTITUCIONAL)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cedula VARCHAR(30) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(40) DEFAULT NULL,
    foto_url VARCHAR(255) DEFAULT 'public/uploads/users_photos/default-user.png',
    tipo_vinculo ENUM('docente','administrativo','obrero','estudiante','pasante','suplente') NOT NULL DEFAULT 'estudiante',
    estado_cuenta ENUM('pendiente_aprobacion','activo','suspendido','rechazado') NOT NULL DEFAULT 'pendiente_aprobacion',
    rol_id INT DEFAULT NULL,
    aprobado_por_id INT DEFAULT NULL,
    fecha_aprobacion DATETIME DEFAULT NULL,
    ultimo_acceso DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE SET NULL,
    CONSTRAINT fk_usuario_aprobador FOREIGN KEY (aprobado_por_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. CONFIGURACIÓN GENERAL DEL SISTEMA E INSTITUCIÓN
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS configuracion_sistema (
    id INT PRIMARY KEY DEFAULT 1,
    institucion_id INT NOT NULL DEFAULT 1,
    nombre_institucion VARCHAR(180) NOT NULL,
    rif_codigo VARCHAR(50) NOT NULL,
    telefono VARCHAR(60) DEFAULT NULL,
    direccion VARCHAR(255) DEFAULT NULL,
    logo_url VARCHAR(255) DEFAULT 'img_sistema/logo-institucion.png',
    modo_sistema ENUM('escuela','universidad') NOT NULL DEFAULT 'escuela',
    sector ENUM('publico','privado') NOT NULL DEFAULT 'privado',
    requiere_aprobacion_registro TINYINT(1) NOT NULL DEFAULT 1,
    nota_reverso_carnet TEXT NOT NULL,
    firma_autoridad_url VARCHAR(255) DEFAULT NULL,
    cargo_autoridad VARCHAR(120) DEFAULT 'Dirección General',
    moneda_principal VARCHAR(20) NOT NULL DEFAULT 'USD'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. PERIODOS LECTIVOS, LAPSOS/CORTES Y UNIDADES CURRICULARES
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS periodos_lectivos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    tipo ENUM('anual','semestral','trimestral') NOT NULL DEFAULT 'anual',
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    estado ENUM('activo','cerrado','planificacion') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lapsos_cortes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    periodo_id INT NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    orden INT NOT NULL DEFAULT 1,
    ponderacion_pct DECIMAL(5,2) NOT NULL DEFAULT 33.33,
    estado ENUM('abierto','cerrado') NOT NULL DEFAULT 'abierto',
    CONSTRAINT fk_lapso_periodo FOREIGN KEY (periodo_id) REFERENCES periodos_lectivos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unidades_curriculares (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(140) NOT NULL,
    nivel_o_trayecto VARCHAR(100) NOT NULL,
    creditos INT NOT NULL DEFAULT 3,
    horas_semanales INT NOT NULL DEFAULT 4,
    docente_id INT DEFAULT NULL,
    CONSTRAINT fk_uc_docente FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. ESTUDIANTES Y PERSONAL (DOCENTE, ADMINISTRATIVO, OBRERO, PASANTE, SUPLENTE)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS estudiantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    codigo_expediente VARCHAR(40) NOT NULL UNIQUE,
    nivel_o_carrera VARCHAR(140) NOT NULL,
    seccion_o_cohorte VARCHAR(80) NOT NULL,
    sexo ENUM('Masculino','Femenino') DEFAULT NULL,
    representante_nombre VARCHAR(150) DEFAULT NULL,
    representante_telefono VARCHAR(40) DEFAULT NULL,
    condiciones_medicas TEXT DEFAULT NULL,
    estado_academico ENUM('Activo','Egresado','Retirado','Suspendido') NOT NULL DEFAULT 'Activo',
    CONSTRAINT fk_est_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fichas_personal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    codigo_empleado VARCHAR(40) NOT NULL UNIQUE,
    cargo VARCHAR(120) NOT NULL,
    departamento_area VARCHAR(120) NOT NULL,
    tipo_personal ENUM('docente','administrativo','obrero','pasante','suplente', 'otros') NOT NULL,
    fecha_ingreso DATE NOT NULL,
    fecha_fin_servicio DATE DEFAULT NULL,
    tutor_o_supervisor_id INT DEFAULT NULL,
    observaciones TEXT DEFAULT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_fp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_fp_supervisor FOREIGN KEY (tutor_o_supervisor_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asignacion_rol_personal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ficha_personal_id INT NOT NULL,
    rol_id INT NOT NULL,
    sede_nombre VARCHAR(100) NOT NULL DEFAULT 'Sede Principal',
    fecha_asignacion DATE NOT NULL,
    CONSTRAINT fk_arp_ficha FOREIGN KEY (ficha_personal_id) REFERENCES fichas_personal(id) ON DELETE CASCADE,
    CONSTRAINT fk_arp_rol FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. CALIFICACIONES, BOLETAS / CONTROL DE ESTUDIO Y CONSTANCIAS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS calificaciones_estudiante (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    unidad_curricular_id INT NOT NULL,
    lapso_corte_id INT NOT NULL,
    docente_id INT DEFAULT NULL,
    nota DECIMAL(5,2) NOT NULL,
    observacion VARCHAR(255) DEFAULT NULL,
    fecha_carga DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    editado_por_id INT DEFAULT NULL,
    fecha_edicion DATETIME DEFAULT NULL,
    UNIQUE KEY uq_nota_unica (estudiante_id, unidad_curricular_id, lapso_corte_id),
    CONSTRAINT fk_cal_est FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
    CONSTRAINT fk_cal_uc FOREIGN KEY (unidad_curricular_id) REFERENCES unidades_curriculares(id) ON DELETE CASCADE,
    CONSTRAINT fk_cal_lapso FOREIGN KEY (lapso_corte_id) REFERENCES lapsos_cortes(id) ON DELETE CASCADE,
    CONSTRAINT fk_cal_docente FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    CONSTRAINT fk_cal_editor FOREIGN KEY (editado_por_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boletas_control_estudio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    periodo_id INT NOT NULL,
    tipo_reporte ENUM('boleta_escolar','control_estudio_univ') NOT NULL,
    promedio_general DECIMAL(5,2) NOT NULL,
    estado_academico VARCHAR(60) NOT NULL,
    codigo_verificacion VARCHAR(80) NOT NULL UNIQUE,
    fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    generado_por_id INT DEFAULT NULL,
    CONSTRAINT fk_bol_est FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
    CONSTRAINT fk_bol_per FOREIGN KEY (periodo_id) REFERENCES periodos_lectivos(id) ON DELETE CASCADE,
    CONSTRAINT fk_bol_gen FOREIGN KEY (generado_por_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS constancias_estudio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    estudiante_id INT NOT NULL,
    periodo_id INT NOT NULL,
    motivo_solicitud VARCHAR(255) NOT NULL,
    dirigida_a VARCHAR(180) NOT NULL DEFAULT 'A quien pueda interesar',
    codigo_verificacion VARCHAR(80) NOT NULL UNIQUE,
    fecha_emision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    emitida_por_id INT DEFAULT NULL,
    CONSTRAINT fk_const_est FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
    CONSTRAINT fk_const_per FOREIGN KEY (periodo_id) REFERENCES periodos_lectivos(id) ON DELETE CASCADE,
    CONSTRAINT fk_const_emi FOREIGN KEY (emitida_por_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. CARNETS EMITIDOS E INFORMACIÓN DEL DESARROLLADOR
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS carnets_emitidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo_portador ENUM('estudiante','docente','administrativo','obrero','pasante','suplente') NOT NULL,
    codigo_carnet VARCHAR(60) NOT NULL UNIQUE,
    fecha_emision DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    estado ENUM('vigente','vencido','anulado') NOT NULL DEFAULT 'vigente',
    emitida_por_id INT DEFAULT NULL,
    CONSTRAINT fk_crn_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_crn_emisor FOREIGN KEY (emitida_por_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS info_desarrollador (
    id INT PRIMARY KEY DEFAULT 1,
    nombre_completo VARCHAR(150) NOT NULL,
    rol_titulo VARCHAR(150) NOT NULL,
    especialidad VARCHAR(200) NOT NULL,
    correo VARCHAR(120) NOT NULL,
    telefono VARCHAR(50) NOT NULL,
    github_url VARCHAR(255) NOT NULL,
    portafolio_url VARCHAR(255) DEFAULT NULL,
    bio_resumen TEXT NOT NULL,
    version_sistema VARCHAR(40) NOT NULL DEFAULT '1.0.0',
    anio VARCHAR(10) NOT NULL DEFAULT '2026'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- DATOS INICIALES (SEED)
-- ============================================================================

INSERT IGNORE INTO roles (id, nombre_rol, descripcion, nivel_acceso) VALUES
(1, 'Administrador General', 'Control total del sistema, configuración, usuarios y roles', 100),
(2, 'Control de Estudios', 'Gestión académica, notas, constancias, boletas y expedientes', 80),
(3, 'Docente / Profesor', 'Carga de calificaciones y consulta de avance estudiantil', 60),
(4, 'Seguridad / Carnetización', 'Emisión de carnets y verificación de identidad', 50),
(5, 'Estudiante', 'Consulta de avance académico y constancias', 20);

INSERT IGNORE INTO permisos (id, modulo, accion, codigo_permiso) VALUES
(1, 'auth', 'aprobar', 'auth.aprobar_cuentas'),
(2, 'roles', 'ver', 'roles.ver'),
(3, 'roles', 'editar', 'roles.editar'),
(4, 'personal', 'ver', 'personal.ver'),
(5, 'personal', 'crear', 'personal.crear'),
(6, 'estudiantes', 'ver', 'estudiantes.ver'),
(7, 'estudiantes', 'crear', 'estudiantes.crear'),
(8, 'calificaciones', 'crear', 'calificaciones.cargar'),
(9, 'calificaciones', 'imprimir', 'calificaciones.reportes'),
(10, 'constancias', 'imprimir', 'constancias.emitir'),
(11, 'carnets', 'imprimir', 'carnets.emitir'),
(12, 'configuracion', 'editar', 'configuracion.editar'),
(13, 'desarrollador', 'ver', 'desarrollador.ver');

INSERT IGNORE INTO rol_permiso (rol_id, permiso_id)
SELECT 1, id FROM permisos;

INSERT IGNORE INTO rol_permiso (rol_id, permiso_id) VALUES
(2, 6), (2, 7), (2, 8), (2, 9), (2, 10), (2, 11), (2, 13),
(3, 6), (3, 8), (3, 9), (3, 13),
(4, 4), (4, 6), (4, 11), (4, 13),
(5, 9), (5, 10), (5, 13);

INSERT IGNORE INTO usuarios (
    id, cedula, nombres, apellidos, email, password, telefono,
    foto_url, tipo_vinculo, estado_cuenta, rol_id
) VALUES
(1, 'V-10000001', 'Administrador', 'SIGA', 'op2020pk@gmail.com',
 '$2y$10$EixZaYVK1fsbw1ZfbX3OXePaWxn96p36WQoeG6Lruj3vjPGga31lW', '0412-0000000',
 'public/uploads/users_photos/default-user.png', 'administrativo', 'activo', 1),
(2, 'V-20000002', 'María Elena', 'Rojas Pérez', 'm.rojas@siga-edu.local',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0414-0000002',
 'public/uploads/users_photos/default-user.png', 'docente', 'activo', 3),
(3, 'V-30000003', 'Carlos Alberto', 'Mendoza Silva', 'c.mendoza@siga-edu.local',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0416-3000003',
 'public/uploads/users_photos/default-user.png', 'estudiante', 'activo', 5),
(4, 'V-30000004', 'Lucía Fernanda', 'Torres Gómez', 'l.torres@siga-edu.local',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0424-0000004',
 'public/uploads/users_photos/default-user.png', 'pasante', 'pendiente_aprobacion', 5);

-- Garantiza que el usuario id = 1 tenga exactamente ese correo y contraseña '123456'
-- incluso si ya existía previamente en la tabla usuarios
UPDATE usuarios
SET email = 'op2020pk@gmail.com',
    password = '$2y$10$EixZaYVK1fsbw1ZfbX3OXePaWxn96p36WQoeG6Lruj3vjPGga31lW',
    estado_cuenta = 'activo',
    rol_id = 1
WHERE id = 1;

INSERT IGNORE INTO configuracion_sistema (
    id, institucion_id, nombre_institucion, rif_codigo, telefono, direccion,
    logo_url, modo_sistema, sector, requiere_aprobacion_registro,
    nota_reverso_carnet, cargo_autoridad, moneda_principal
) VALUES (
    1, 1, 'Unidad Educativa y Universitaria SIGA-EDU', 'J-40987654-1',
    '+58 244-000-0000', 'Av. Principal del Campus Institucional, Sector Central',
    'img_sistema/logo-institucion.png', 'escuela', 'privado', 1,
    'Este carnet es personal e intransferible y acredita al portador dentro de la institución. En caso de extravío, por favor notifíquelo de inmediato a la Oficina de Control de Estudios o Seguridad.',
    'Dirección Académica / Control de Estudios', 'USD'
);

INSERT IGNORE INTO periodos_lectivos (id, nombre, tipo, fecha_inicio, fecha_fin, estado) VALUES
(1, 'Periodo Lectivo 2026-2027', 'anual', '2026-09-15', '2027-07-15', 'activo');

INSERT IGNORE INTO lapsos_cortes (id, periodo_id, nombre, orden, ponderacion_pct, estado) VALUES
(1, 1, '1er Lapso / Corte I', 1, 33.33, 'abierto'),
(2, 1, '2do Lapso / Corte II', 2, 33.33, 'abierto'),
(3, 1, '3er Lapso / Corte III', 3, 33.34, 'abierto');

INSERT IGNORE INTO unidades_curriculares (id, codigo, nombre, nivel_o_trayecto, creditos, horas_semanales, docente_id) VALUES
(1, 'MAT-101', 'Matemática Aplicada', '1er Año / Trayecto I', 4, 5, 2),
(2, 'INF-102', 'Algoritmos y Programación', '1er Año / Trayecto I', 4, 6, 2),
(3, 'LEN-103', 'Lenguaje y Comunicación', '1er Año / Trayecto I', 3, 4, 2);

INSERT IGNORE INTO estudiantes (
    id, usuario_id, codigo_expediente, nivel_o_carrera, seccion_o_cohorte, sexo,
    representante_nombre, representante_telefono, condiciones_medicas, estado_academico
) VALUES
(1, 3, 'EXP-2026-0001', '1er Año / Informática', 'Sección A', 'Masculino',
 'Carmen Silva', '0416-5551234', 'Ninguna reportada', 'Activo');

INSERT IGNORE INTO fichas_personal (
    id, usuario_id, codigo_empleado, cargo, departamento_area,
    tipo_personal, fecha_ingreso, fecha_fin_servicio, observaciones, activo
) VALUES
(1, 2, 'EMP-DOC-001', 'Profesor Titular', 'Coordinación Académica',
 'docente', '2024-01-15', NULL, 'Docente activo', 1);

INSERT IGNORE INTO asignacion_rol_personal (id, ficha_personal_id, rol_id, sede_nombre, fecha_asignacion) VALUES
(1, 1, 3, 'Sede Principal', '2024-01-15');

INSERT IGNORE INTO info_desarrollador (
    id, nombre_completo, rol_titulo, especialidad, correo, telefono,
    github_url, portafolio_url, bio_resumen, version_sistema, anio
) VALUES (
    1, 'Omar Antonio Pinto Monzón', 'Desarrollador de Sistemas y Educador Técnico',
    'PHP, MySQL, Python (Tkinter/SQLite3), Linux y Arquitectura Web',
    'omar.pinto@siga-edu.local', '+58 412-367-9938',
    'https://github.com/op2020pk-ux', 'https://github.com/op2020pk-ux',
    'Sistema integral adaptable para escuelas básicas y universidades, diseñado con enfoque modular, claridad operativa y soporte para entornos LAMPP/Linux.',
    '1.0.0', '2026'
);


USE `siga_edu`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `plan_evaluacion` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;