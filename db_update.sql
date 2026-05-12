-- ============================================================
-- SCRIPT DE ACTUALIZACIÓN DE BASE DE DATOS
-- Ejecutar este script en tu servidor Debian para añadir los campos faltantes
-- ============================================================

USE rh_sistema;

-- 1. Actualizar tabla usuarios (Campos de sesión y recuperación)
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS session_id VARCHAR(255) DEFAULT NULL AFTER autorizado;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS token_recuperacion VARCHAR(255) DEFAULT NULL AFTER session_id;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS token_expira DATETIME DEFAULT NULL AFTER token_recuperacion;

-- 2. Asegurar que la tabla personas tenga todos los campos nuevos
ALTER TABLE personas ADD COLUMN IF NOT EXISTS rfc VARCHAR(13) UNIQUE AFTER curp;
ALTER TABLE personas ADD COLUMN IF NOT EXISTS genero ENUM('masculino','femenino','otro') AFTER fecha_nacimiento;
ALTER TABLE personas ADD COLUMN IF NOT EXISTS estado_civil ENUM('soltero','casado','divorciado','viudo','union_libre') AFTER genero;
ALTER TABLE personas ADD COLUMN IF NOT EXISTS numero_ext VARCHAR(20) AFTER calle;
ALTER TABLE personas ADD COLUMN IF NOT EXISTS numero_int VARCHAR(20) AFTER numero_ext;
ALTER TABLE personas ADD COLUMN IF NOT EXISTS contacto_emergencia_parentesco VARCHAR(50) AFTER contacto_emergencia_telefono;

-- 3. Crear nuevas tablas si no existen (Módulos de Incidencias, Documentos, Evaluaciones)
CREATE TABLE IF NOT EXISTS categorias_documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documentos (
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

CREATE TABLE IF NOT EXISTS incidencias (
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

CREATE TABLE IF NOT EXISTS evaluaciones (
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

CREATE TABLE IF NOT EXISTS log_eliminados (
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

-- 4. Insertar categorías de documentos si la tabla está vacía
INSERT IGNORE INTO categorias_documentos (id, nombre) VALUES
(1, 'INE / IFE'),
(2, 'CURP'),
(3, 'Acta de Nacimiento'),
(4, 'Comprobante de Domicilio'),
(5, 'RFC / Constancia Fiscal'),
(6, 'Título Profesional / Cédula'),
(7, 'Carta de No Antecedentes Penales'),
(8, 'Número de Seguridad Social (NSS)'),
(9, 'Contrato Firmado'),
(10, 'Foto'),
(11, 'Otro');
