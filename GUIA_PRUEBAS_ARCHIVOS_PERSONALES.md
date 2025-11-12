# 🧪 Guía de Pruebas: Archivos Personales en wzoneapp

## Antes de Comenzar

### Requisitos Previos
1. ✅ Base de datos `payroll` con tabla `worker_files` poblada
2. ✅ Trabajadores activos con archivos asignados
3. ✅ Servidor PHP funcionando correctamente
4. ✅ Navegadores para pruebas (Chrome, Firefox, Safari)
5. ✅ Dispositivo móvil o emulador

### Datos de Prueba

Insertar en `worker_files`:
```sql
INSERT INTO worker_files (worker_id, office, worker_name, document_type, file_name, file_path, uploaded_at) 
VALUES 
('EMP001', 'Oficina Central', 'Juan Pérez García', 'Certificado de Antecedentes', 'certificado_juan.pdf', '/uploads/worker_files/certificado_juan.pdf', NOW()),
('EMP001', 'Oficina Central', 'Juan Pérez García', 'Licencia de Conducción', 'licencia_juan.pdf', '/uploads/worker_files/licencia_juan.pdf', NOW()-INTERVAL 5 DAY);
```

---

## 📋 Plan de Pruebas

### SECCIÓN 1: Pruebas de API Backend

#### Prueba 1.1: Verificar que la función existe
**Objetivo:** Confirmar que el endpoint responde correctamente
**Pasos:**
1. Abrir cliente HTTP (Postman, Thunder Client, curl)
2. Hacer POST a: `https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`
3. Headers: `Content-Type: application/json`
4. Body:
```json
{
  "action": "get_worker_personal_files",
  "worker_id": "EMP001"
}
```

**Resultado Esperado:**
- Status: 200 OK
- Response: JSON con success=true y array de files

```json
{
  "success": true,
  "files": [
    {
      "id": 1,
      "worker_id": "EMP001",
      "document_type": "Certificado de Antecedentes",
      "file_name": "certificado_juan.pdf",
      ...
    }
  ],
  "total": 2
}
```

#### Prueba 1.2: Validación de seguridad
**Objetivo:** Verificar que no se filtra información de otros trabajadores
**Pasos:**
1. Hacer POST con worker_id diferente
2. Verificar que solo retorna archivos de ese trabajador

**Resultado Esperado:**
- Solo archivos del worker_id solicitado

#### Prueba 1.3: Manejo de errores
**Objetivo:** Verificar respuesta ante errores
**Pasos:**
1. Omitir worker_id en el request
2. Verificar manejo de error

**Resultado Esperado:**
- Error 400 Bad Request con mensaje descriptivo

---

### SECCIÓN 2: Pruebas de Frontend - Vista Desktop

#### Prueba 2.1: Carga de la página
**Objetivo:** Verificar que la página carga correctamente
**Pasos:**
1. Abrir navegador en http://localhost/wzoneapp/
2. Ingresar con credenciales de prueba (EMP001)
3. Esperar a que cargue el dashboard

**Resultado Esperado:**
- ✅ Dashboard visible
- ✅ Sección "Mis Archivos Personales" visible
- ✅ Sin errores en consola

#### Prueba 2.2: Visualización de tabla
**Objetivo:** Verificar que los archivos aparecen en tabla
**Pasos:**
1. Scrollear hasta la sección "Mis Archivos Personales"
2. Verificar que aparece tabla con:
   - Encabezados: Tipo de Documento, Nombre del Archivo, Oficina, Fecha, Acciones
   - Datos del trabajador

**Resultado Esperado:**
- ✅ Tabla visible con datos correctos
- ✅ Formato de fecha: dd/mm/yyyy hh:mm
- ✅ Botones ver (ojo) y descargar (flecha)

#### Prueba 2.3: Abrir archivo en modal
**Objetivo:** Verificar visualización en PDF
**Pasos:**
1. Hacer clic en icono de ojo (👁)
2. Esperar que se cargue el modal

**Resultado Esperado:**
- ✅ Modal PDF abierto
- ✅ Título mostrado correctamente
- ✅ PDF visible dentro del iframe
- ✅ Botones de cerrar y descargar visibles

#### Prueba 2.4: Descargar archivo
**Objetivo:** Verificar descarga desde modal
**Pasos:**
1. Desde modal PDF, hacer clic en "Descargar"
2. Completar descarga
3. Verificar archivo descargado

**Resultado Esperado:**
- ✅ Descarga inicia automáticamente
- ✅ Archivo guardado con nombre original
- ✅ Archivo válido y abre correctamente

#### Prueba 2.5: Descargar desde tabla
**Objetivo:** Verificar descarga directa desde tabla
**Pasos:**
1. Desde tabla, hacer clic en icono de descargar
2. Completar descarga

**Resultado Esperado:**
- ✅ Descarga inicia automáticamente
- ✅ Archivo descargado correctamente

---

### SECCIÓN 3: Pruebas de Frontend - Vista Móvil

#### Prueba 3.1: Abrir en dispositivo móvil
**Objetivo:** Verificar responsive design
**Pasos:**
1. Abrir DevTools (F12)
2. Activar "Toggle Device Toolbar"
3. Seleccionar dispositivo (iPhone 12 o similar)
4. Recargar página
5. Login e ir a "Mis Archivos Personales"

**Resultado Esperado:**
- ✅ Tabla no visible (oculta con d-md-none)
- ✅ Tarjetas visibles en lugar de tabla
- ✅ Layout adaptado a pantalla pequeña

#### Prueba 3.2: Visualización de tarjetas
**Objetivo:** Verificar renderizado de tarjetas móviles
**Pasos:**
1. Scrollear los archivos en modo móvil
2. Verificar estructura de cada tarjeta

**Resultado Esperado:**
- ✅ Cada archivo en tarjeta separada
- ✅ Título en header gris oscuro
- ✅ Información: Archivo, Oficina, Fecha
- ✅ Botones ver/descargar en fila

#### Prueba 3.3: Interacción móvil
**Objetivo:** Verificar que botones funcionan en móvil
**Pasos:**
1. Tocar botón "Ver"
2. Modal se abre
3. Tocar botón "Descargar" desde modal

**Resultado Esperado:**
- ✅ Respuesta rápida a toques
- ✅ Modal se abre y cierra correctamente
- ✅ Descarga funciona en móvil

#### Prueba 3.4: Orientación
**Objetivo:** Verificar en orientación horizontal
**Pasos:**
1. Cambiar DevTools a landscape
2. Verificar comportamiento

**Resultado Esperado:**
- ✅ Layout se adapta
- ✅ Todo sigue siendo legible
- ✅ Sin elementos overflow

---

### SECCIÓN 4: Pruebas de Funcionalidad

#### Prueba 4.1: Registro de actividad
**Objetivo:** Verificar que se registran vistas y descargas
**Pasos:**
1. Ver un archivo (hacer clic en ojo)
2. Descargar un archivo (hacer clic en flecha)
3. Verificar en BD: SELECT * FROM activity_log WHERE entity_id = 'EMP001'

**Resultado Esperado:**
- ✅ Actividad "view_personal_file" registrada
- ✅ Actividad "download_personal_file" registrada
- ✅ Descripción con nombre del archivo

#### Prueba 4.2: Caché y actualización
**Objetivo:** Verificar que los datos se actualizan
**Pasos:**
1. Agregar nuevo archivo a BD para el trabajador
2. Recargar página
3. Verificar que aparece el nuevo archivo

**Resultado Esperado:**
- ✅ Nuevo archivo visible después de recargar
- ✅ Lista actualizada correctamente

#### Prueba 4.3: Múltiples archivos
**Objetivo:** Verificar comportamiento con muchos archivos
**Pasos:**
1. Insertar 10+ archivos para el mismo trabajador
2. Cargar página
3. Scrollear tabla/tarjetas

**Resultado Esperado:**
- ✅ Todos los archivos visibles
- ✅ Sin problemas de rendimiento
- ✅ Scroll fluido

---

### SECCIÓN 5: Pruebas de Seguridad

#### Prueba 5.1: Aislamiento de datos
**Objetivo:** Verificar que cada trabajador solo ve sus archivos
**Pasos:**
1. Login con EMP001
2. Verificar archivos visibles
3. Logout
4. Login con EMP002 (si existe)
5. Verificar que no ve archivos de EMP001

**Resultado Esperado:**
- ✅ EMP001 ve solo sus archivos
- ✅ EMP002 ve solo sus archivos
- ✅ Completa seguridad

#### Prueba 5.2: Validación de sesión
**Objetivo:** Verificar que sin sesión no se carga
**Pasos:**
1. Limpiar localStorage (DevTools > Storage)
2. Recargar página
3. Verificar redirección a login

**Resultado Esperado:**
- ✅ Redirección a login
- ✅ No se cargan datos

#### Prueba 5.3: Manipulación de URL
**Objetivo:** Verificar que no se puede acceder con URL directa
**Pasos:**
1. Logout
2. Intentar acceder a /wzoneapp/ directamente
3. Verificar redirección

**Resultado Esperado:**
- ✅ Redirección a login
- ✅ Sin acceso a dashboard

---

### SECCIÓN 6: Pruebas de Compatibilidad

#### Prueba 6.1: Chrome/Chromium
**Objetivo:** Prueba en navegador Chromium
**Pasos:**
1. Abrir en Google Chrome
2. Completar todas las pruebas de usuario básicas
3. Verificar consola (F12)

**Resultado Esperado:**
- ✅ Sin errores en consola
- ✅ Funcionalidad completa

#### Prueba 6.2: Firefox
**Objetivo:** Prueba en Firefox
**Pasos:**
1. Abrir en Mozilla Firefox
2. Completar flujo básico
3. Verificar consola

**Resultado Esperado:**
- ✅ Sin errores
- ✅ Todo funciona igual

#### Prueba 6.3: Safari
**Objetivo:** Prueba en Safari (si disponible)
**Pasos:**
1. Abrir en Safari
2. Completar pruebas
3. Especialmente verificar descargas

**Resultado Esperado:**
- ✅ Descargas funcionan
- ✅ Sin problemas específicos de Safari

#### Prueba 6.4: Edge
**Objetivo:** Prueba en Microsoft Edge
**Pasos:**
1. Abrir en Edge
2. Completar flujo

**Resultado Esperado:**
- ✅ Compatible
- ✅ Funcional

---

### SECCIÓN 7: Pruebas de Rendimiento

#### Prueba 7.1: Tiempo de carga
**Objetivo:** Medir tiempo de carga de archivos
**Pasos:**
1. Abrir DevTools > Performance
2. Grabar
3. Cargar dashboard
4. Detener grabación
5. Analizar tiempos

**Resultado Esperado:**
- ✅ Carga < 3 segundos
- ✅ Archivos cargados < 1 segundo después

#### Prueba 7.2: Consumo de memoria
**Objetivo:** Verificar que no hay fugas de memoria
**Pasos:**
1. DevTools > Memory
2. Tomar snapshot inicial
3. Abrir/cerrar varios modales
4. Tomar snapshot final
5. Comparar

**Resultado Esperado:**
- ✅ Memoria estable
- ✅ Sin crecimiento excesivo

---

## 📊 Matriz de Pruebas

| # | Prueba | Desktop | Móvil | Estado |
|---|--------|---------|-------|--------|
| 1.1 | API responde | ✅ | ✅ | Pendiente |
| 1.2 | Seguridad de datos | ✅ | ✅ | Pendiente |
| 1.3 | Manejo de errores | ✅ | ✅ | Pendiente |
| 2.1 | Carga página | ✅ | ✅ | Pendiente |
| 2.2 | Tabla visible | ✅ | - | Pendiente |
| 2.3 | Modal PDF | ✅ | ✅ | Pendiente |
| 2.4 | Descargar modal | ✅ | ✅ | Pendiente |
| 2.5 | Descargar tabla | ✅ | - | Pendiente |
| 3.1 | Responsive | - | ✅ | Pendiente |
| 3.2 | Tarjetas móvil | - | ✅ | Pendiente |
| 3.3 | Interacción móvil | - | ✅ | Pendiente |
| 3.4 | Orientación | - | ✅ | Pendiente |
| 4.1 | Registro actividad | ✅ | ✅ | Pendiente |
| 4.2 | Actualización datos | ✅ | ✅ | Pendiente |
| 4.3 | Múltiples archivos | ✅ | ✅ | Pendiente |
| 5.1 | Aislamiento datos | ✅ | ✅ | Pendiente |
| 5.2 | Validación sesión | ✅ | ✅ | Pendiente |
| 5.3 | Manipulación URL | ✅ | ✅ | Pendiente |
| 6.1 | Chrome | ✅ | ✅ | Pendiente |
| 6.2 | Firefox | ✅ | ✅ | Pendiente |
| 6.3 | Safari | ✅ | ✅ | Pendiente |
| 6.4 | Edge | ✅ | ✅ | Pendiente |
| 7.1 | Tiempo carga | ✅ | ✅ | Pendiente |
| 7.2 | Memoria | ✅ | ✅ | Pendiente |

---

## 🔧 Checklist de Cierre

- [ ] Todas las pruebas completadas
- [ ] Documentación actualizada
- [ ] Código revisado
- [ ] Base de datos verificada
- [ ] Archivos de prueba disponibles
- [ ] Equipo entrenado
- [ ] Ready para producción
- [ ] Backup realizado

---

## 📝 Notas de Pruebas

### Bugs Encontrados
(Completar durante pruebas)

---

## ✅ Firma de Aprobación

| Rol | Nombre | Fecha | Firma |
|-----|--------|-------|-------|
| QA | | | |
| Dev | | | |
| Gerente | | | |

---

## 📞 Contacto de Soporte

Para reportar problemas:
1. Documentar el paso exacto donde falla
2. Incluir screenshot o video
3. Mostrar errores de consola (F12)
4. Proporcionar ID del trabajador usado
5. Indicar navegador y SO

---

**Versión:** 1.0
**Última actualización:** 12 de Noviembre de 2025
**Estado:** 🟢 Listo para ejecutar pruebas
