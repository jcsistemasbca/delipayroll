# Delipayroll Backend - API REST con PHP y MySQL

Backend completo para el dashboard administrativo de Delipayroll desarrollado en PHP con MySQL.

## 🏗️ Estructura del Proyecto

```
backend/
├── config/
│   └── database.php          # Configuración de base de datos
├── classes/
│   ├── Worker.php            # Clase para gestión de trabajadores
│   ├── Document.php          # Clase para gestión de documentos
│   └── Manual.php            # Clase para gestión de manuales
├── api/
│   ├── workers.php           # API REST para trabajadores
│   ├── documents.php         # API REST para documentos
│   ├── manuals.php           # API REST para manuales
│   └── dashboard.php         # API REST para dashboard/estadísticas
├── uploads/
│   ├── documents/            # Archivos PDF de documentos
│   └── manuals/              # Archivos PDF de manuales
├── install.php               # Script de instalación
├── .htaccess                 # Configuración Apache
└── README.md                 # Este archivo
```

## 🚀 Instalación y Configuración

### Requisitos del Sistema

- **PHP 7.4+** con extensiones:
  - PDO MySQL
  - FileInfo
  - JSON
- **MySQL 5.7+ / MariaDB 10.2+**
- **Apache** con mod_rewrite habilitado
- **10MB** espacio libre para uploads

### 1. Configuración de la Base de Datos

Edita `config/database.php` con tus credenciales:

```php
private $host = "localhost";
private $db_name = "delipayroll_db";
private $username = "tu_usuario";
private $password = "tu_contraseña";
```

### 2. Instalación Automática

Ejecuta el script de instalación:

```bash
php install.php
```

O visita en el navegador:
```
http://localhost/delipayroll/backend/install.php
```

Este script:
- ✅ Crea la base de datos `delipayroll_db`
- ✅ Crea todas las tablas necesarias
- ✅ Configura índices y relaciones
- ✅ Opcionalmente inserta datos de ejemplo

### 3. Configuración de Apache

Asegúrate de que mod_rewrite esté habilitado:

```bash
sudo a2enmod rewrite
sudo systemctl reload apache2
```

### 4. Permisos de Carpetas

Configura permisos para uploads:

```bash
chmod 755 uploads/
chmod 755 uploads/documents/
chmod 755 uploads/manuals/
```

## 📡 API Endpoints

### Base URL
```
http://localhost/delipayroll/backend/api/
```

### 👥 Workers API (`/workers`)

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/workers` | Obtener todos los trabajadores |
| `GET` | `/workers/{id}` | Obtener trabajador específico |
| `GET` | `/workers/active` | Obtener trabajadores activos |
| `GET` | `/workers/search?q={query}` | Buscar trabajadores |
| `GET` | `/workers/stats` | Obtener estadísticas |
| `POST` | `/workers` | Crear nuevo trabajador |
| `PUT` | `/workers/{id}` | Actualizar trabajador |
| `DELETE` | `/workers/{id}` | Eliminar trabajador |

#### Ejemplo de Payload (POST/PUT):
```json
{
  "name": "Juan Pérez",
  "address": "Calle 123 #45-67, Bogotá",
  "phone": "310-555-0123",
  "birthdate": "1985-03-15",
  "position": "Desarrollador",
  "startDate": "2023-01-15",
  "emergencyContact": "María Pérez - 320-555-0456",
  "additionalInfo": "Información adicional",
  "status": "active"
}
```

### 📄 Documents API (`/documents`)

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/documents` | Obtener todos los documentos |
| `GET` | `/documents/{id}` | Obtener documento específico |
| `GET` | `/documents/by-worker?worker_id={id}` | Documentos por trabajador |
| `GET` | `/documents/by-week?week={week}` | Documentos por semana |
| `GET` | `/documents/stats` | Obtener estadísticas |
| `POST` | `/documents/upload` | Cargar archivo (multipart/form-data) |
| `DELETE` | `/documents/{id}` | Eliminar documento |

#### Ejemplo de Upload (POST multipart):
```
worker_id: W_123456_abc
week: 2024-W30
type: timecard|summary|payment
file: [PDF FILE]
```

### 📚 Manuals API (`/manuals`)

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/manuals` | Obtener todos los manuales |
| `GET` | `/manuals/{id}` | Obtener manual específico |
| `GET` | `/manuals/active` | Obtener manual activo |
| `GET` | `/manuals/stats` | Obtener estadísticas |
| `GET` | `/manuals/{id}/download` | Descargar manual |
| `POST` | `/manuals/upload` | Cargar manual (multipart/form-data) |
| `PUT` | `/manuals/{id}/activate` | Activar manual |
| `DELETE` | `/manuals/{id}` | Eliminar manual |

#### Ejemplo de Upload Manual (POST multipart):
```
title: Manual de Procedimientos 2024
description: Descripción del manual
is_active: true
file: [PDF FILE]
```

### 📊 Dashboard API (`/dashboard`)

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/dashboard` | Resumen básico |
| `GET` | `/dashboard/stats` | Estadísticas completas |
| `GET` | `/dashboard/activity?limit=10` | Actividad reciente |
| `GET` | `/dashboard/summary` | Resumen completo |

## 🗄️ Estructura de Base de Datos

### Tabla: `workers`
```sql
- id (INT, AUTO_INCREMENT, PRIMARY KEY)
- worker_id (VARCHAR(50), UNIQUE)
- name (VARCHAR(255))
- address (TEXT)
- phone (VARCHAR(20))
- birthdate (DATE)
- position (VARCHAR(100))
- start_date (DATE)
- emergency_contact (VARCHAR(255))
- additional_info (TEXT)
- status (ENUM: 'active', 'inactive')
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

### Tabla: `documents`
```sql
- id (INT, AUTO_INCREMENT, PRIMARY KEY)
- document_id (VARCHAR(50), UNIQUE)
- worker_id (VARCHAR(50), FOREIGN KEY)
- week_year (VARCHAR(10))
- timecard_file (VARCHAR(255))
- timecard_size (INT)
- timecard_uploaded_at (TIMESTAMP)
- summary_file (VARCHAR(255))
- summary_size (INT)
- summary_uploaded_at (TIMESTAMP)
- payment_file (VARCHAR(255))
- payment_size (INT)
- payment_uploaded_at (TIMESTAMP)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

### Tabla: `manuals`
```sql
- id (INT, AUTO_INCREMENT, PRIMARY KEY)
- manual_id (VARCHAR(50), UNIQUE)
- title (VARCHAR(255))
- description (TEXT)
- file_name (VARCHAR(255))
- file_size (INT)
- file_path (VARCHAR(500))
- is_active (BOOLEAN)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

### Tabla: `activity_log`
```sql
- id (INT, AUTO_INCREMENT, PRIMARY KEY)
- activity_type (ENUM: 'worker', 'document', 'manual')
- action (ENUM: 'create', 'update', 'delete', 'upload')
- entity_id (VARCHAR(50))
- description (TEXT)
- metadata (JSON)
- created_at (TIMESTAMP)
```

## 🔧 Configuración Avanzada

### Límites de Archivos

En `config/database.php`:
```php
const MAX_FILE_SIZE = 10485760; // 10MB
const ALLOWED_EXTENSIONS = ['pdf'];
```

### Timezone

Por defecto configurado para Colombia:
```php
const TIMEZONE = 'America/Bogota';
```

### Headers CORS

Ya configurados para desarrollo local. Para producción, modifica en cada API:
```php
header("Access-Control-Allow-Origin: https://tu-dominio.com");
```

## 🔒 Seguridad

### Validaciones Implementadas

- ✅ **Sanitización de inputs** con `htmlspecialchars()`
- ✅ **Validación de tipos de archivo** (solo PDF)
- ✅ **Límites de tamaño** de archivos
- ✅ **Validación MIME type** real
- ✅ **Queries preparadas** (previene SQL injection)
- ✅ **Validación de formatos** (teléfono, fechas, etc.)

### Recomendaciones para Producción

1. **Cambiar credenciales** de base de datos
2. **Configurar HTTPS** obligatorio
3. **Implementar autenticación** JWT/Sessions
4. **Configurar rate limiting**
5. **Logs de auditoría** detallados
6. **Backup automático** de base de datos

## 🧪 Testing

### Test Básico con cURL

```bash
# Obtener trabajadores
curl -X GET http://localhost/delipayroll/backend/api/workers

# Crear trabajador
curl -X POST http://localhost/delipayroll/backend/api/workers \
  -H "Content-Type: application/json" \
  -d '{"name":"Test User","address":"Test Address","phone":"3105550123","birthdate":"1990-01-01","position":"Test","startDate":"2024-01-01"}'

# Obtener estadísticas
curl -X GET http://localhost/delipayroll/backend/api/dashboard/stats
```

### Respuestas de la API

Todas las respuestas siguen este formato:

**Éxito:**
```json
{
  "status": "success",
  "message": "Descripción del resultado",
  "data": { ... }
}
```

**Error:**
```json
{
  "status": "error",
  "message": "Descripción del error",
  "errors": ["lista", "de", "errores"]
}
```

## 📋 Troubleshooting

### Error: "Connection failed"
- Verificar credenciales en `config/database.php`
- Asegurar que MySQL esté ejecutándose
- Verificar que el usuario tenga permisos

### Error: "File upload failed"
- Verificar permisos de carpeta `uploads/`
- Revisar límites PHP: `upload_max_filesize`, `post_max_size`
- Verificar espacio en disco

### Error: "Method not allowed"
- Verificar que mod_rewrite esté habilitado
- Revisar configuración `.htaccess`
- Comprobar estructura de URLs

### Error: "CORS"
- Verificar headers en cada archivo API
- Configurar Apache para manejar OPTIONS
- Revisar configuración del frontend

## 🚀 Integración con Frontend

Para conectar con el frontend existente, modifica `assets/js/app.js`:

```javascript
// Configuración de API
const API_BASE_URL = 'http://localhost/delipayroll/backend/api';

// Ejemplo de función para obtener trabajadores
async function fetchWorkers() {
  try {
    const response = await fetch(`${API_BASE_URL}/workers`);
    const data = await response.json();
    
    if (data.status === 'success') {
      return data.data;
    } else {
      throw new Error(data.message);
    }
  } catch (error) {
    console.error('Error fetching workers:', error);
    return [];
  }
}
```

## 📈 Monitoreo y Logs

Los logs se almacenan en:
- **Apache Access Log**: `logs/access.log`
- **Apache Error Log**: `logs/error.log`
- **Activity Log**: Tabla `activity_log` en la base de datos

## 📞 Soporte

Para soporte técnico:
1. Revisar logs de error
2. Verificar configuración de base de datos
3. Comprobar permisos de archivos
4. Validar estructura de requests

---

**Delipayroll Backend v1.0**  
API REST completa para gestión de recursos humanos
