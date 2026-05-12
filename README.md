# Sistema de Catálogo de Empleados — RH
**Versión 1.0.0** | PHP + MariaDB | Bootstrap 5

---

## Requisitos del Servidor

- PHP 8.0 o superior
- MariaDB 10.4+ o MySQL 8.0+
- Extensiones PHP: PDO, PDO_MySQL, GD, fileinfo
- Servidor web: Apache o Nginx

---

## Instalación

### Opción A — Instalador web (recomendado)

1. Sube la carpeta `rh_system/` a tu servidor web (ej: `htdocs/rh_system`)
2. Da permisos de escritura a las carpetas:
   ```
   chmod -R 755 uploads/
   chmod 755 config/
   ```
3. Abre en tu navegador: `http://tuservidor/rh_system/install.php`
4. Llena el formulario con los datos de tu base de datos
5. ¡Listo! El sistema se configura automáticamente
6. **Elimina `install.php` del servidor por seguridad**

### Opción B — Instalación manual

1. Crea la base de datos en MariaDB:
   ```sql
   CREATE DATABASE rh_sistema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Importa el esquema:
   ```bash
   mysql -u root -p rh_sistema < database.sql
   ```
3. Edita `config/database.php` con tus credenciales
4. Genera el hash de tu contraseña:
   ```php
   echo password_hash('TuPassword123', PASSWORD_BCRYPT);
   ```
5. Actualiza el usuario admin en la BD:
   ```sql
   UPDATE usuarios SET email='admin@tuempresa.com', password='HASH_GENERADO' WHERE id=1;
   ```

---

## Estructura del Proyecto

```
rh_system/
├── install.php              # Instalador (eliminar después)
├── index.php                # Dashboard principal
├── database.sql             # Esquema completo de BD
├── config/
│   └── database.php         # Configuración de BD y app
├── includes/
│   ├── functions.php        # Funciones globales
│   ├── header.php           # Header/sidebar
│   ├── footer.php           # Footer
│   ├── form_persona.php     # Formulario compartido
│   └── ver_persona.php      # Vista expediente compartida
├── auth/
│   ├── login.php
│   └── logout.php
├── modules/
│   ├── aspirantes/          # CRUD aspirantes
│   ├── empleados/           # CRUD empleados
│   ├── bajas/               # Gestión de bajas y reactivaciones
│   ├── documentos/          # Subida y gestión de documentos
│   ├── incidencias/         # Bitácora de comportamiento
│   ├── catalogos/           # Departamentos y puestos
│   ├── reportes/            # Generación de reportes HTML/CSV
│   └── log/                 # Log de accesos al sistema
├── assets/
│   ├── css/style.css        # Estilos principales
│   └── js/app.js            # JavaScript
└── uploads/
    ├── documentos/          # Archivos de documentos
    └── fotos/               # Fotos de perfil
```

---

## Credenciales por Defecto

| Campo | Valor |
|-------|-------|
| Email | admin@empresa.com |
| Contraseña | Admin123! |

> ⚠️ **Cambia la contraseña inmediatamente después de instalar**

---

## Flujo de Estatus de Personas

```
ASPIRANTE → [Contratar] → ACTIVO → [Dar de Baja] → BAJA
                                                       ↓
                               ACTIVO ← [Reactivar] ←─┘
```

---

## Módulos Incluidos

| Módulo | Descripción |
|--------|-------------|
| Dashboard | Estadísticas y accesos rápidos |
| Aspirantes | Registro y gestión de candidatos |
| Empleados Activos | Catálogo de empleados en servicio |
| Bajas | Historial y reactivación de bajas |
| Documentos | Carga y consulta de documentos por categoría |
| Incidencias | Bitácora de comportamiento y actitud |
| Departamentos/Puestos | Catálogos administrables |
| Reportes | Exportación HTML/CSV de todos los módulos |
| Log de Accesos | Auditoría de actividad en el sistema |

---

## Seguridad

- Sesiones con timeout de 30 minutos de inactividad
- Contraseñas con hash bcrypt
- Protección CSRF básica
- Validación de tipos de archivo en uploads
- Protección de directorio uploads con .htaccess
- Log de todas las acciones importantes

---

Desarrollado con PHP 8 + MariaDB + Bootstrap 5
