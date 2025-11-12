# ⚡ Guía Rápida: Verificar la Corrección

## 🎯 Objetivo
Verificar que la subida de archivos ahora funciona correctamente.

---

## ⏱️ Tiempo: 5 minutos

### Paso 1: Limpiar Caché (1 minuto)

#### En Windows/Linux (Chrome, Firefox, Edge):
1. Presiona **Ctrl + Shift + Del**
2. Selecciona:
   - ☑ Cookies y otros datos de sitios
   - ☑ Archivos almacenados en caché
3. Selecciona: "Todos los tiempos"
4. Haz clic en "Borrar datos"
5. Cierra el navegador completamente

#### En Mac (Chrome, Firefox, Safari):
1. Presiona **Cmd + Shift + Del** (o en Safari: Safari → Preferencias)
2. Limpia caché similar a arriba
3. Cierra el navegador

---

### Paso 2: Recargar la Aplicación (1 minuto)

1. Abre navegador
2. Ve a: https://delitrack-delipayroll.jbb2s5.easypanel.host/index.html
3. Presiona **Ctrl + F5** (Windows/Linux) o **Cmd + Shift + R** (Mac)
4. Aguarda a que cargue completamente (5-10 segundos)

---

### Paso 3: Probar la Subida (2 minutos)

1. Una vez cargado, haz clic en **"Documentos Individuales"** en el menú izquierdo
2. Selecciona un **trabajador** del dropdown
3. Selecciona un **tipo de documento** (ej: Certificado, Contrato, etc.)
4. Haz clic en **"Elegir archivo"**
5. Selecciona un archivo:
   - PDF preferiblemente
   - O JPG/PNG
   - Máximo 10 MB
6. Haz clic en **"Subir Archivo"**

---

### Paso 4: Verificar Éxito (1 minuto)

#### ✅ Si todo funciona:
- Verás el mensaje: **"Archivo subido correctamente"** en verde
- El archivo aparecerá en la tabla "Documentos Individuales Cargados"
- La tabla se recargará automáticamente

#### ❌ Si hay error:
- Verás mensaje de error en rojo
- **Ve al Paso 5**

---

### Paso 5: Debugging (Si hay error)

#### Opción A: Usa el Test HTML
1. Abre: https://delitrack-delipayroll.jbb2s5.easypanel.host/test_upload_worker_file.html
2. Completa los campos:
   - Worker ID: 1
   - Office: Oficina Principal
   - Worker Name: Juan Perez
   - Document Type: Certificado
3. Selecciona un archivo
4. Haz clic en "Subir Archivo"
5. Verifica el "Log de Ejecución"

#### Opción B: Usa DevTools
1. Abre DevTools: **F12** (Windows/Linux) o **Cmd + Option + I** (Mac)
2. Ve a la pestaña **"Network"**
3. Intenta subir un archivo
4. Busca la petición POST a `upload_worker_file.php`
5. Verifica:
   - **Status:** Debe ser 200 (verde)
   - **Response:** Debe mostrar `"status":"success"`
6. Si dice `"status":"error"`, lee el "message"

---

## 📊 Interpretación de Respuestas

### ✅ ÉXITO (Status 200)
```json
{
  "status": "success",
  "message": "Archivo subido correctamente.",
  "data": {
    "file_id": 42,
    "file_name": "documento.pdf",
    "file_path": "/backend/uploads/worker_files/...",
    "worker_id": 123
  }
}
```
→ **Significa:** El archivo se subió correctamente ✅

### ❌ ERROR (Status 400)
```json
{
  "status": "error",
  "message": "El archivo excede el tamaño máximo permitido de 10MB.",
  "data": null
}
```
→ **Significa:** Hay un problema específico, verifica el mensaje

---

## 🔍 Errores Comunes y Soluciones

| Error | Causa | Solución |
|-------|-------|----------|
| "No se proporcionó un ID de trabajador" | Caché viejo | Limpia caché (Ctrl+Shift+Del) |
| "Tipo de archivo no permitido" | Archivo no es PDF/JPG/PNG | Usa solo PDF, JPG o PNG |
| "El archivo excede el tamaño máximo de 10MB" | Archivo muy grande | Usa archivo menor a 10MB |
| "No se pudo guardar el archivo en el servidor" | Permiso de carpeta | Verifica `/backend/uploads/` permisos |
| Status 500 | Error del servidor | Verifica logs de PHP |

---

## 📱 Verificación en la Base de Datos (Opcional)

Si quieres verificar que el archivo se guardó en la base de datos:

1. Accede a PhpMyAdmin o similar
2. Base de datos: `payroll`
3. Tabla: `worker_files`
4. Verifica que haya un nuevo registro con:
   - ✅ worker_id correcto
   - ✅ file_name con nombre del archivo
   - ✅ file_path con ruta al archivo
   - ✅ uploaded_at con fecha/hora actual

---

## 🎉 Conclusión

Si completaste todos los pasos y el archivo se subió exitosamente:

### ✅ La Corrección Funcionó

El error ha sido corregido y la funcionalidad de subida de archivos está lista para usar.

---

## 📞 Necesitas Más Ayuda?

Si algo no funciona después de estos pasos:

1. **Lee:** `README_ERROR_SOLUCION.md` (explicación completa)
2. **Lee:** `CORRECCION_UPLOAD_WORKER_FILE.md` (diagnóstico técnico)
3. **Usa:** `test_upload_worker_file.html` (página de prueba)

---

**Documentos Relacionados:**
- ✅ SOLUCION_RAPIDA.txt
- ✅ README_ERROR_SOLUCION.md
- ✅ CORRECCION_UPLOAD_WORKER_FILE.md
- ✅ test_upload_worker_file.html

---

**Versión:** 1.0  
**Fecha:** 12 de Noviembre de 2025  
**Status:** ✅ Completado
