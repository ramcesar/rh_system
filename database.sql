-- ============================================================
-- SISTEMA DE CATÁLOGO DE EMPLEADOS - RH
-- Base de datos MariaDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS rh_sistema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rh_sistema;

-- ============================================================
-- TABLA: usuarios (acceso al sistema)
-- ============================================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    activo TINYINT(1) DEFAULT 1,
    autorizado TINYINT(1) DEFAULT 1,
    session_id VARCHAR(255) DEFAULT NULL,
    token_recuperacion VARCHAR(255) DEFAULT NULL,
    token_expira DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: log_accesos
-- ============================================================
CREATE TABLE log_accesos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    accion VARCHAR(100) NOT NULL,
    descripcion TEXT,
    ip VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: departamentos
-- ============================================================
CREATE TABLE departamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: puestos
-- ============================================================
CREATE TABLE puestos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    departamento_id INT,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: categorias_documentos
-- ============================================================
CREATE TABLE categorias_documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: personas (aspirantes y empleados)
-- ============================================================
CREATE TABLE personas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    -- Estatus
    estatus ENUM('aspirante','activo','baja') NOT NULL DEFAULT 'aspirante',
    -- Datos personales
    nombre VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(100) NOT NULL,
    apellido_materno VARCHAR(100),
    curp VARCHAR(18) UNIQUE,
    rfc VARCHAR(13) UNIQUE,
    fecha_nacimiento DATE,
    genero ENUM('masculino','femenino','otro'),
    estado_civil ENUM('soltero','casado','divorciado','viudo','union_libre'),
    -- Contacto
    telefono VARCHAR(20),
    celular VARCHAR(20),
    email VARCHAR(100),
    -- Dirección
    calle VARCHAR(150),
    numero_ext VARCHAR(20),
    numero_int VARCHAR(20),
    colonia VARCHAR(100),
    municipio VARCHAR(100),
    estado VARCHAR(100),
    codigo_postal VARCHAR(10),
    -- Contacto de emergencia
    contacto_emergencia_nombre VARCHAR(150),
    contacto_emergencia_telefono VARCHAR(20),
    contacto_emergencia_parentesco VARCHAR(50),
    -- Foto
    foto VARCHAR(255),
    -- Notas
    notas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: historial_laboral (periodos de trabajo)
-- ============================================================
CREATE TABLE historial_laboral (
    id INT AUTO_INCREMENT PRIMARY KEY,
    persona_id INT NOT NULL,
    -- Datos laborales del periodo
    departamento_id INT,
    puesto_id INT,
    tipo_contrato ENUM('indefinido','temporal','honorarios','practicas','otro'),
    salario DECIMAL(10,2),
    fecha_ingreso DATE NOT NULL,
    -- Baja
    fecha_baja DATE,
    motivo_baja TEXT,
    -- Control
    activo TINYINT(1) DEFAULT 1 COMMENT '1 = periodo actual activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE CASCADE,
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id) ON DELETE SET NULL,
    FOREIGN KEY (puesto_id) REFERENCES puestos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: documentos
-- ============================================================
CREATE TABLE documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    persona_id INT NOT NULL,
    categoria_id INT,
    nombre_original VARCHAR(255) NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta VARCHAR(500) NOT NULL,
    tipo_mime VARCHAR(100),
    tamanio INT COMMENT 'en bytes',
    descripcion TEXT,
    subido_por INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE CASCADE,
    FOREIGN KEY (categoria_id) REFERENCES categorias_documentos(id) ON DELETE SET NULL,
    FOREIGN KEY (subido_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: incidencias (bitácora de comportamiento)
-- ============================================================
CREATE TABLE incidencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    persona_id INT NOT NULL,
    fecha_evento DATE NOT NULL,
    descripcion TEXT NOT NULL,
    registrado_por INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE CASCADE,
    FOREIGN KEY (registrado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: evaluaciones (Exámenes psicométricos, técnicos, etc.)
-- ============================================================
CREATE TABLE evaluaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    persona_id INT NOT NULL,
    tipo ENUM('psicometrico','tecnico','aptitud','personalidad','otro') DEFAULT 'psicometrico',
    nombre_examen VARCHAR(150) NOT NULL,
    fecha_evaluacion DATE NOT NULL,
    resultado_puntaje DECIMAL(5,2) COMMENT 'Puntaje obtenido si aplica',
    resultado_descripcion TEXT COMMENT 'Conclusión o resumen de la evaluación',
    documento_adjunto VARCHAR(255) COMMENT 'Ruta a PDF de resultados',
    registrado_por INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE CASCADE,
    FOREIGN KEY (registrado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLA: log_eliminados (Auditoría de eliminaciones permanentes)
-- ============================================================
CREATE TABLE log_eliminados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    persona_id INT,
    nombre_completo VARCHAR(255),
    curp VARCHAR(18),
    email VARCHAR(150),
    motivo_eliminacion TEXT NOT NULL,
    fecha_eliminacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    eliminado_por INT,
    datos_completos_json LONGTEXT,
    FOREIGN KEY (eliminado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- DATOS INICIALES
-- ============================================================

-- Usuario administrador por defecto (password: Admin123!)
INSERT INTO usuarios (nombre, email, password) VALUES 
('Administrador RH', 'admin@empresa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Departamentos de ejemplo
INSERT INTO departamentos (nombre) VALUES 
('Recursos Humanos'),
('Administración'),
('Operaciones'),
('Ventas'),
('Tecnología');

-- Puestos de ejemplo
INSERT INTO puestos (nombre, departamento_id) VALUES
('Gerente de RH', 1),
('Coordinador de RH', 1),
('Contador', 2),
('Auxiliar Administrativo', 2),
('Supervisor de Operaciones', 3),
('Operador', 3),
('Ejecutivo de Ventas', 4),
('Desarrollador', 5);

-- Categorías de documentos
INSERT INTO categorias_documentos (nombre) VALUES
('INE / IFE'),
('CURP'),
('Acta de Nacimiento'),
('Comprobante de Domicilio'),
('RFC / Constancia Fiscal'),
('Título Profesional / Cédula'),
('Carta de No Antecedentes Penales'),
('Número de Seguridad Social (NSS)'),
('Contrato Firmado'),
('Foto'),
('Otro');
