# 🚀 Despliegue en Easypanel - Delipayroll

## 📋 Estado Actual

✅ **Frontend configurado**: Apunta a `https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api`
✅ **Base de datos configurada**: MySQL en Docker con puerto 3307
✅ **Backend preparado**: Archivos PHP listos para subir

## 🔧 Pasos para completar el despliegue:

### 1. Subir archivos del backend a Easypanel

Necesitas copiar toda la carpeta `/backend/` al contenedor:

```
backend/
├── api/
│   ├── workers.php
│   ├── documents.php  
│   ├── manuals.php
│   └── dashboard.php
├── classes/
│   ├── Worker.php
│   ├── Document.php
│   └── Manual.php
├── config/
│   └── database.php
├── .htaccess
├── setup.php (nuevo)
├── test.php (nuevo)
└── install.php
```

### 2. Ejecutar la instalación

Una vez subidos los archivos, visita:
```
https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/setup.php
```

### 3. Verificar conectividad

Probar la API con:
```
https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/test.php
```

### 4. Verificar el frontend

Abrir:
```
https://delitrack-delipayroll.jbb2s5.easypanel.host/
```

Deberías ver: 🟢 **"Backend conectado"** en la esquina superior derecha.

## 🔍 Solución de problemas

### Error 500 en el backend:
- Verificar que todos los archivos estén subidos
- Revisar los logs de PHP en Easypanel
- Ejecutar `setup.php` para verificar la instalación

### Error de conexión a base de datos:
- Verificar credenciales en `database.php`:
  - Host: `46.202.178.219`
  - Puerto: `3307`
  - Base de datos: `payroll`
  - Usuario: `adminpayroll`
  - Contraseña: `34976534e3b60410ff86`

### Frontend no conecta:
- Verificar que la URL en `config.js` sea correcta
- Abrir consola del navegador (F12) para ver errores
- Verificar que no haya problemas de CORS

## 📁 Archivos clave actualizados:

### `config.js`
```javascript
BACKEND_URL: 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api'
```

### `api.js`  
```javascript
BASE_URL: 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api'
```

### `database.php`
```php
private $host = "46.202.178.219";
private $port = "3307";
private $db_name = "payroll";
private $username = "adminpayroll";
private $password = "34976534e3b60410ff86";
```

## ✅ Lista de verificación:

- [ ] Archivos del backend subidos a Easypanel
- [ ] `setup.php` ejecutado exitosamente  
- [ ] `test.php` responde correctamente
- [ ] Base de datos conectada
- [ ] Frontend muestra "Backend conectado"
- [ ] Crear primer trabajador funciona

Una vez completados estos pasos, el sistema estará 100% funcional en tu VPS con Easypanel. 🎉
