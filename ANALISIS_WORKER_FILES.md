# Análisis: Visualización de Documentos Personales en wzoneapp

## 📋 Resumen Ejecutivo
El objetivo es permitir que los trabajadores en el módulo `wzoneapp` visualicen y descarguen los documentos individuales que les han sido asignados en la tabla `worker_files`.

## 🗄️ Estructura de la Base de Datos

### Tabla: `worker_files`
```sql
CREATE TABLE `worker_files` (
  `id` int NOT NULL,                           -- ID único del registro
  `worker_id` varchar(50) NOT NULL,            -- ID del trabajador (FK a workers)
  `office` varchar(100) DEFAULT NULL,          -- Oficina/Sucursal
  `worker_name` varchar(255) DEFAULT NULL,     -- Nombre del trabajador
  `document_type` varchar(100) NOT NULL,       -- Tipo de documento (ej: Certificado, Licencia, etc)
  `file_name` varchar(255) NOT NULL,           -- Nombre del archivo
  `file_path` varchar(500) NOT NULL,           -- Ruta del archivo en servidor
  `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP -- Fecha de carga
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## 🔧 Componentes del Sistema Actual

### 1. Frontend (wzoneapp)
**Archivos:**
- `index.html` - HTML principal (ya tiene sección "Mis Archivos Personales")
- `assets/js/worker-api_v3.js` - API client
- `assets/js/worker-app_v4.js` - Lógica de la aplicación
- `assets/js/worker-auth_v1.js` - Autenticación
- `assets/css/worker-style.css` - Estilos

**Estado Actual:**
- ✅ Modal PDF disponible (#pdfModal)
- ✅ Funciones de autenticación funcionando
- ✅ Estructura HTML con sección "Mis Archivos Personales" lista
- ❌ No hay carga de archivos personales desde worker_files
- ❌ No hay métodos de API para obtener archivos del trabajador

### 2. Backend (API)
**Archivos:**
- `backend/api/worker_data.php` - API principal de datos del trabajador
- `backend/api/get_worker_files.php` - Obtiene archivos de worker_files
- `backend/config/database.php` - Conexión a BD

**Estado Actual:**
- ✅ get_worker_files.php existe pero recibe GET o POST
- ✅ worker_data.php tiene métodos para otros datos
- ❌ No hay acción específica en worker_data.php para get_worker_personal_files

## 📋 Flujo de Implementación

### Paso 1: Backend API (worker_data.php)
**Agregar nueva acción:** `get_worker_personal_files`
- Obtiene archivos de la tabla worker_files para un worker_id específico
- Retorna: id, document_type, file_name, file_path, uploaded_at, worker_name

### Paso 2: Frontend API (worker-api_v3.js)
**Nuevos métodos:**
1. `getWorkerPersonalFiles(workerId)` - Llamada al endpoint backend
2. `getPersonalFileDirectUrl(filePath)` - Genera URL directa del archivo

### Paso 3: Lógica de la App (worker-app_v4.js)
**Nuevas funciones:**
1. `loadWorkerPersonalFiles()` - Carga los archivos personales
2. `renderWorkerPersonalFiles(files)` - Renderiza tabla/tarjetas responsivas
3. `viewPersonalFile(fileId)` - Abre archivo en modal PDF
4. `downloadPersonalFile(fileId)` - Descarga el archivo

### Paso 4: HTML (index.html)
**Ya existe:** Sección "Mis Archivos Personales" con div #workerUploadedFiles
**Pendiente:** Cargar esta sección con datos reales

### Paso 5: CSS (worker-style.css)
**Agregar:** Estilos para tarjetas responsivas de archivos personales

## 🎯 Flujo de Datos

```
Usuario autentica
    ↓
Portal carga dashboard
    ↓
loadDashboard() se ejecuta
    ↓
loadWorkerPersonalFiles() se llama
    ↓
API: getWorkerPersonalFiles(workerId)
    ↓
Backend: worker_data.php → get_worker_personal_files
    ↓
SELECT * FROM worker_files WHERE worker_id = ?
    ↓
Retorna JSON con archivos
    ↓
renderWorkerPersonalFiles() muestra archivos en tabla/tarjetas
    ↓
Usuario puede ver, descargar, visualizar archivos
```

## 📦 Respuesta de API Esperada

```json
{
  "success": true,
  "files": [
    {
      "id": 1,
      "worker_id": "EMP001",
      "office": "Oficina Central",
      "worker_name": "Juan Pérez",
      "document_type": "Certificado de Antecedentes",
      "file_name": "certificado_juan_2024.pdf",
      "file_path": "/uploads/worker_files/certificado_juan_2024.pdf",
      "uploaded_at": "2025-11-12 10:30:00"
    },
    {
      "id": 2,
      "worker_id": "EMP001",
      "office": "Oficina Central",
      "worker_name": "Juan Pérez",
      "document_type": "Licencia de Conducción",
      "file_name": "licencia_juan.pdf",
      "file_path": "/uploads/worker_files/licencia_juan.pdf",
      "uploaded_at": "2025-11-10 14:15:00"
    }
  ]
}
```

## 🔐 Consideraciones de Seguridad

1. **Autenticación:** Solo trabajadores autenticados pueden ver sus propios archivos
2. **Autorización:** Backend debe validar que el worker_id en la solicitud coincida con el sesión actual
3. **Validación de rutas:** Los file_path deben estar fuera de la raíz web o protegidos con .htaccess

## ✅ Checklist de Implementación

- [ ] Crear función `getWorkerPersonalFiles()` en worker_data.php
- [ ] Agregar métodos en worker-api_v3.js
- [ ] Implementar funciones de carga en worker-app_v4.js
- [ ] Agregar estilos CSS responsivos
- [ ] Actualizar loadDashboard() para cargar archivos personales
- [ ] Probar en navegador
- [ ] Probar en dispositivo móvil
- [ ] Verificar descargas de archivos
- [ ] Verificar visualización en modal PDF

## 🚀 Puntos de Integración

1. **HTML:** Sección ya existe en index.html (#workerUploadedFiles)
2. **CSS:** Agregar estilos a worker-style.css
3. **JavaScript API:** Agregar métodos a worker-api_v3.js
4. **JavaScript App:** Agregar lógica a worker-app_v4.js
5. **Backend:** Agregar caso en switch() de worker_data.php

## 📝 Notas

- Los archivos están en la tabla `worker_files` con ruta en `file_path`
- Ya existe una sección HTML preparada para "Mis Archivos Personales"
- El modal PDF (#pdfModal) se puede reutilizar para visualizar archivos
- Los métodos de descarga ya están implementados en worker-app_v4.js
