# Delipayroll - Conexión a Base de Datos

## 🎯 Estado Actual

**¡SÍ! El frontend ahora está conectado a la base de datos** 

## 🔧 Configuración para usar la Base de Datos

### 1. Preparar el Backend PHP

```bash
# Navegar al directorio backend
cd /media/jairo/3D29-22C0/server-mac/delipayroll/backend/

# Ejecutar instalación de base de datos
php install.php
```

### 2. Configurar el Servidor Web

Asegúrate de que tienes:
- **Apache** con **mod_rewrite** habilitado
- **PHP 7.4+** 
- **MySQL 5.7+**

### 3. Configurar la URL del Backend

Edita el archivo `assets/js/config.js`:

```javascript
const CONFIG = {
    // Cambiar esta URL según tu configuración
    BACKEND_URL: 'https://delitrack-delipayroll.jbb2s5.easypanel.host/delipayroll/backend/api',
    
    // Para XAMPP:
    // BACKEND_URL: 'http://localhost/delipayroll/backend/api',
    
    // Para WAMP:
    // BACKEND_URL: 'http://localhost/delipayroll/backend/api',
    
    // Para servidor remoto:
    // BACKEND_URL: 'https://tudominio.com/delipayroll/backend/api',
};
```

## 🚀 Funcionamiento

### Detección Automática
El sistema detecta automáticamente si el backend está disponible:

- **✅ Backend Conectado**: Usa la base de datos MySQL
- **⚠️ Modo Local**: Funciona con localStorage como respaldo

### Indicador Visual
En la barra superior verás:
- 🟢 **"Backend conectado"** = Conectado a la base de datos
- 🟡 **"Modo local"** = Usando localStorage

### Migración Automática
Si tienes datos en localStorage y conectas el backend:
- El sistema te preguntará si deseas migrar los datos
- La migración es automática y segura

## 📋 Funciones Conectadas a la Base de Datos

### ✅ Trabajadores
- ✅ Crear trabajador
- ✅ Editar trabajador  
- ✅ Eliminar trabajador
- ✅ Listar trabajadores
- ✅ Cambiar estado (activo/inactivo)
- ✅ Estadísticas en tiempo real

### ✅ Documentos
- ✅ Cargar documentos PDF
- ✅ Organizar por trabajador y semana
- ✅ Validación de archivos
- ✅ Historial completo

### ✅ Manuales
- ✅ Cargar manuales de empresa
- ✅ Sistema de versiones
- ✅ Activar/desactivar manuales
- ✅ Descargas

### ✅ Dashboard
- ✅ Estadísticas en tiempo real
- ✅ Conteo automático
- ✅ Actividad reciente
- ✅ Resumen de datos

## 🔍 Verificar Conexión

### 1. Abrir el Dashboard
```
https://delitrack-delipayroll.jbb2s5.easypanel.host/
```

### 2. Revisar el Indicador
Mira la esquina superior derecha:
- Si dice **"Backend conectado"** ✅ = Todo funciona
- Si dice **"Modo local"** ⚠️ = Revisa la configuración

### 3. Consola del Navegador
Abre F12 y busca:
```
✅ Backend conectado exitosamente
```

## 🐛 Solución de Problemas

### Backend no conecta:
1. Verifica que Apache esté corriendo
2. Verifica que MySQL esté corriendo  
3. Ejecuta `php install.php` en `/backend/`
4. Revisa la URL en `config.js`

### Error de CORS:
- El `.htaccess` ya está configurado
- Verifica que `mod_rewrite` esté habilitado

### Base de datos no existe:
```bash
cd backend/
php install.php
```

## 📁 Estructura de Archivos

```
delipayroll/
├── index.html (✅ Conectado a BD)
├── assets/
│   ├── js/
│   │   ├── config.js (⚙️ Configuración)
│   │   ├── api.js (🔌 Conexión API)
│   │   └── app.js (✅ Lógica actualizada)
└── backend/ (✅ Backend completo)
    ├── api/ (REST endpoints)
    ├── classes/ (Clases PHP)
    ├── config/ (Base de datos)
    └── install.php (Instalador)
```

## ✨ ¡Sistema Completo!

El sistema Delipayroll ahora es una aplicación **full-stack completa**:

- **Frontend**: HTML5, Bootstrap 5, JavaScript moderno
- **Backend**: PHP 7.4+, MySQL, REST API
- **Base de datos**: Tablas automáticas, validación, seguridad
- **Integración**: Conexión automática con fallback local

¡Todo listo para usar en producción! 🎉
