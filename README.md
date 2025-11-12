# Delipayroll - Sistema de Gestión de Recursos Humanos

Sistema completo de gestión de recursos humanos con dashboard administrativo moderno y portal del trabajador PWA.

## 🌟 Características Principales

### 🔐 Sistema de Autenticación
- **Login unificado** con usuario `admin` y contraseña `DeliPayroll2025!`
- **Selector de oficinas**: Bissonnet, Dallas, West
- **Gestión por oficinas** con códigos únicos (BSN, DAL, WST)
- **Sesiones seguras** con validación de credenciales

### 🏢 Gestión Multi-Oficina
- **Dashboard administrativo** con filtros por oficina
- **Trabajadores por sede** con campo `office` en base de datos
- **Estadísticas segmentadas** por ubicación
- **Códigos de oficina** para identificación rápida

### 👥 Gestión Completa de Trabajadores
- **Registro detallado**: nombre, dirección, teléfono, fecha nacimiento
- **Información laboral**: cargo, fecha ingreso, oficina asignada
- **Contacto de emergencia** y datos adicionales
- **Estados activo/inactivo** con control total
- **Worker ID único** para acceso al portal

### 📱 Portal del Trabajador (PWA)
- **Aplicación web progresiva** en `/workerzone/`
- **Acceso por Worker ID** sin contraseñas complejas
- **Interfaz móvil optimizada** para trabajadores
- **Instalable como app** en dispositivos móviles
- **Offline ready** con service worker

### 📄 Sistema de Documentos
- **Carga por trabajador y semana**:
  - Tarjeta de horas trabajadas
  - Resumen de horas y valores
  - Comprobante de pago
- **Gestión temporal** por períodos semanales
- **Historial completo** de documentos
- **Validación de archivos** PDF únicamente

### 📚 Manuales de Empresa
- **Biblioteca de manuales** en PDF
- **Control de versiones** y activación
- **Acceso desde portal del trabajador**
- **Gestión centralizada** desde dashboard

### 📊 Dashboard con Métricas
- **Estadísticas en tiempo real**:
  - Total de trabajadores por oficina
  - Trabajadores activos/inactivos
  - Documentos pendientes
  - Actividad semanal
- **Gráficos interactivos** con Chart.js
- **Exportación de datos** (Excel, PDF, Print)

## 🏗️ Estructura del Proyecto

```
delipayroll/
├── login.html                  # Sistema de autenticación
├── index.html                  # Dashboard administrativo principal
├── workers.sql                 # Estructura de base de datos
├── workerzone/                 # Portal PWA del trabajador
│   ├── index.html             # Aplicación del trabajador
│   ├── manifest.json          # Manifest PWA
│   └── sw.js                  # Service Worker
├── backend/                   # API REST en PHP
│   ├── config.php            # Configuración de base de datos
│   ├── workers.php           # Endpoints de trabajadores
│   ├── documents.php         # Gestión de documentos
│   └── manuals.php           # API de manuales
├── assets/
│   ├── css/
│   │   └── style.css         # Estilos personalizados
│   └── js/
│       ├── app.js            # Lógica principal del dashboard
│       └── api.js            # Cliente API y utilidades
└── README.md                 # Este archivo
```

## 🛠️ Tecnologías Utilizadas

### Frontend
- **HTML5** - Estructura semántica moderna
- **CSS3** - Diseño responsive con variables CSS
- **JavaScript ES6+** - Lógica de aplicación moderna
- **Bootstrap 5.3** - Framework CSS responsive
- **Bootstrap Icons** - Iconografía completa
- **DataTables** - Tablas avanzadas con exportación
- **Chart.js** - Gráficos interactivos

### Backend & Base de Datos
- **PHP 7.4+** - API REST robusta
- **MySQL 8.0+** - Base de datos relacional
- **Estructura normalizada** con foreign keys
- **Endpoints RESTful** bien definidos

### PWA (Progressive Web App)
- **Service Worker** - Funcionalidad offline
- **Web App Manifest** - Instalación como app nativa
- **Responsive Design** - Optimizado para móviles
- **Local Storage** - Persistencia de datos

## 🚀 Instalación y Configuración

### 1. Requisitos del Sistema
```bash
# Servidor web con PHP 7.4+
# MySQL 8.0+
# Navegador moderno (Chrome 90+, Firefox 88+, Safari 14+, Edge 90+)
```

### 2. Configuración de Base de Datos
```bash
# Importar estructura de base de datos
mysql -u root -p < workers.sql

# Configurar credenciales en backend/config.php
```

### 3. Configuración del Backend
```php
// backend/config.php
<?php
$host = 'localhost';
$dbname = 'delipayroll';
$username = 'tu_usuario';
$password = 'tu_contraseña';
?>
```

### 4. Despliegue
```bash
# Subir archivos al servidor web
# Configurar permisos de escritura para uploads/
chmod 755 uploads/
```

## 📋 Guía de Uso

### 🔐 Acceso al Sistema
1. **Ingresa a `login.html`**
2. **Usuario**: `admin` (pre-rellenado)
3. **Selecciona oficina**: Bissonnet, Dallas o West
4. **Contraseña**: `DeliPayroll2025!`
5. **Acceso directo**: Alt+1/2/3 para oficinas

### 👨‍💼 Dashboard Administrativo
1. **Vista general** con métricas por oficina
2. **Gestión de trabajadores** con filtros avanzados
3. **Carga de documentos** por trabajador/semana
4. **Administración de manuales** de empresa
5. **Exportación de datos** en múltiples formatos

### 📱 Portal del Trabajador
1. **Acceso con Worker ID** en `/workerzone/`
2. **Visualización de documentos** personales
3. **Descarga de manuales** de empresa
4. **Interfaz móvil** optimizada

## 🔧 Funcionalidades Técnicas

### 🔒 Seguridad
- **Validación de sesiones** con sessionStorage
- **Sanitización de inputs** en frontend y backend
- **Validación de tipos de archivo** (solo PDF)
- **Códigos de oficina** para segregación de datos

### 📊 Exportación de Datos
- **Excel (.xlsx)** - Datos completos
- **PDF** - Reportes formateados
- **Print** - Impresión directa
- **Filtros avanzados** por oficina/estado

### 🌐 API REST
- **GET /backend/workers.php** - Lista de trabajadores
- **POST /backend/workers.php** - Crear trabajador
- **PUT /backend/workers.php** - Actualizar trabajador
- **DELETE /backend/workers.php** - Eliminar trabajador
- **Documentos y manuales** con endpoints específicos

### 📱 PWA Features
- **Instalable** en dispositivos móviles
- **Funcionalidad offline** básica
- **Actualizaciones automáticas** del service worker
- **Iconos adaptativos** para diferentes dispositivos

## 🎨 Personalización

### Colores y Tema
```css
/* assets/css/style.css */
:root {
    --primary-color: #1e3c72;
    --secondary-color: #2a5298;
    --dark-color: #212529;
    --darker-color: #1a1e21;
    --success-color: #198754;
    --warning-color: #ffc107;
    --danger-color: #dc3545;
}
```

### Configuración de Oficinas
```javascript
// Agregar nuevas oficinas en login.html y app.js
const OFFICES = {
    'NuevaOficina': {
        name: 'NuevaOficina',
        displayName: 'Administrador - Nueva Oficina',
        code: 'NEW'
    }
};
```

## 📊 Base de Datos

### Tabla: workers
```sql
- worker_id (PRIMARY KEY, AUTO_INCREMENT)
- first_name, last_name, phone, address
- date_of_birth, position, start_date
- emergency_contact_name, emergency_contact_phone
- office (Bissonnet, Dallas, West)
- status (active, inactive)
- created_at, updated_at
```

### Tabla: documents
```sql
- document_id (PRIMARY KEY, AUTO_INCREMENT)
- worker_id (FOREIGN KEY)
- week_number, year
- timecard_hours, summary_hours, payment_receipt
- created_at
```

### Tabla: manuals
```sql
- manual_id (PRIMARY KEY, AUTO_INCREMENT)
- title, description, file_path
- is_active, created_at
```

## 🔄 Flujo de Trabajo

1. **Login** → Selección de oficina → Dashboard
2. **Registro de trabajadores** → Asignación de oficina
3. **Carga de documentos** → Por trabajador/semana
4. **Gestión de manuales** → Disponibles para trabajadores
5. **Portal trabajador** → Acceso con Worker ID

## 🚀 Mejoras Implementadas

- ✅ **Sistema de autenticación** unificado
- ✅ **Gestión multi-oficina** completa
- ✅ **Portal PWA** para trabajadores
- ✅ **API REST** robusta en PHP
- ✅ **Base de datos** normalizada
- ✅ **Exportación de datos** múltiple
- ✅ **Dashboard** con métricas en tiempo real

## 🔮 Roadmap Futuro

- [ ] **Notificaciones push** para trabajadores
- [ ] **Reportes avanzados** con filtros temporales
- [ ] **Sistema de permisos** granular
- [ ] **Integración con nómina** externa
- [ ] **Chat interno** empresa-trabajador
- [ ] **Geolocalización** para check-in/out
- [ ] **Modo offline** completo
- [ ] **Multi-idioma** (Español/Inglés)

## 📞 Soporte Técnico

### Troubleshooting
- **Verificar conexión** a base de datos
- **Revisar logs** del servidor web
- **Validar permisos** de archivos
- **Comprobar JavaScript** habilitado

### Logs Importantes
- **PHP Error Log** - Errores del backend
- **Browser Console** - Errores del frontend
- **Network Tab** - Fallos de API calls

## 🏷️ Versiones

- **v1.0** - Dashboard básico con localStorage
- **v2.0** - Sistema de autenticación y multi-oficina
- **v2.1** - Portal PWA del trabajador
- **v2.2** - API REST y base de datos MySQL

---

## 📄 Licencia

**Delipayroll System v2.2**  
© 2025 - Sistema propietario para uso interno de Delipayroll  
Todos los derechos reservados

