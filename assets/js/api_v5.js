// Delipayroll Frontend - API Integration
// Configuración para conectar con el backend PHP

// Configuración de la API - usar CONFIG si está disponible
const API_CONFIG = {
  BASE_URL:
    typeof CONFIG !== "undefined" && CONFIG.BACKEND_URL
      ? CONFIG.BACKEND_URL
      : "https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api",
  ENDPOINTS: {
    WORKERS: "/workers",
    DOCUMENTS: "/documents",
    MANUALS: "/manuals",
    DASHBOARD: "/dashboard",
    TIMECARD: "/timecard.php",
    GENERATE_TIMECARD_REPORT: "/generate_timecard_report.php", 
    GENERATE_SUMMARY_REPORT: "/generar_summary_rep.html", 
  },
  HEADERS: {
    "Content-Type": "application/json",
    Accept: "application/json",
  },
};

// Clase para manejar las llamadas a la API
class DelipayrollAPI {
  // Método genérico para hacer requests
  static async request(endpoint, options = {}) {
    const url = `${API_CONFIG.BASE_URL}${endpoint}`;

    const defaultOptions = {
      headers: API_CONFIG.HEADERS,
      ...options,
    };

    try {
      const response = await fetch(url, defaultOptions);
      const data = await response.json();

      if (data.status === "success") {
        return { success: true, data: data.data, message: data.message };
      } else {
        return { success: false, message: data.message, errors: data.errors };
      }
    } catch (error) {
      console.error("API Request Error:", error);
      return { success: false, message: "Error de conexión con el servidor" };
    }
  }

  static getApiUrl(endpoint) {
    return `${API_CONFIG.BASE_URL}${endpoint}`;
  }

  // Método para upload de archivos
  static async uploadFile(endpoint, formData) {
  const url = `${API_CONFIG.BASE_URL}${endpoint}`;

  try {
    const response = await fetch(url, {
      method: "POST",
      body: formData,
    });

    const data = await response.json();

    // ⭐ Detectar ambos formatos (status y success)
    if (data.status === "success" || data.success === true) {
      return { success: true, data: data.data, message: data.message };
    } else {
      return { success: false, message: data.message, errors: data.errors };
    }
  } catch (error) {
    console.error("Upload Error:", error);
    return { success: false, message: "Error al cargar el archivo" };
  }
}

  // ===== INICIO DE CÓDIGO NUEVO =====
  /**
   * Sube un archivo individual (no semanal) para un trabajador.
   * @param {string} workerId 
   * @param {string} workerName
   * @param {string} office
   * @param {string} documentType 
   * @param {File} file 
   * @returns {Promise<object>}
   */
  static async uploadIndividualDocument(workerId, workerName, office, documentType, file) {
      const formData = new FormData();
      formData.append('worker_id', workerId);
      formData.append('worker_name', workerName); // Nuevo
      formData.append('office', office);         // Nuevo
      formData.append('document_type', documentType);
      formData.append('file', file);

      return this.uploadFile('/upload_worker_file.php', formData);
  }
  // ===== FIN DE CÓDIGO NUEVO =====

  /**
   * Obtiene todos los archivos individuales de los trabajadores.
   * @returns {Promise<object>}
   */
  static async getWorkerFiles(office = null) {
    let endpoint = '/get_worker_files.php';
    
    // Añadimos la oficina como un parámetro de consulta en la URL
    if (office) {
      endpoint += `?office=${encodeURIComponent(office)}`;
    }
    
    return await this.request(endpoint);
  }

  /**
   * Elimina un archivo individual.
   * @param {number} fileId 
   * @returns {Promise<object>}
   */
  static async deleteWorkerFile(fileId) {
    // Usamos 'request' con método POST para enviar el ID
    return await this.request('/delete_worker_file.php', {
      method: 'POST',
      body: JSON.stringify({ id: fileId })
    });
  }

  // === WORKERS API ===

  // Obtener todos los trabajadores
  static async getWorkers() {
    return await this.request(API_CONFIG.ENDPOINTS.WORKERS);
  }

  // Obtener trabajador específico
  static async getWorker(workerId) {
    return await this.request(`${API_CONFIG.ENDPOINTS.WORKERS}/${workerId}`);
  }

  // Obtener trabajadores activos
  static async getActiveWorkers() {
    return await this.request(`${API_CONFIG.ENDPOINTS.WORKERS}/active`);
  }

  // Buscar trabajadores
  static async searchWorkers(query) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.WORKERS}/search?q=${encodeURIComponent(query)}`,
    );
  }

  // Crear trabajador
  static async createWorker(workerData) {
    return await this.request(API_CONFIG.ENDPOINTS.WORKERS, {
      method: "POST",
      body: JSON.stringify(workerData),
    });
  }

  // Actualizar trabajador
  static async updateWorker(workerId, workerData) {
    return await this.request(`${API_CONFIG.ENDPOINTS.WORKERS}/${workerId}`, {
      method: "PUT",
      body: JSON.stringify(workerData),
    });
  }

  // Eliminar trabajador
  static async deleteWorker(workerId) {
    return await this.request(`${API_CONFIG.ENDPOINTS.WORKERS}/${workerId}`, {
      method: "DELETE",
    });
  }

  // Obtener estadísticas de trabajadores
  static async getWorkerStats() {
    return await this.request(`${API_CONFIG.ENDPOINTS.WORKERS}/stats`);
  }

  // === DOCUMENTS API ===

  // Obtener todos los documentos
  static async getDocuments() {
    return await this.request(API_CONFIG.ENDPOINTS.DOCUMENTS);
  }

  // Obtener documento específico
  static async getDocument(documentId) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.DOCUMENTS}/${documentId}`,
    );
  }

  // Obtener documentos por trabajador
  static async getDocumentsByWorker(workerId) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.DOCUMENTS}/by-worker?worker_id=${workerId}`,
    );
  }

  // Obtener documentos por semana
  static async getDocumentsByWeek(week) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.DOCUMENTS}/by-week?week=${week}`,
    );
  }

  // Cargar documento
  static async uploadDocument(workerId, week, type, file) {
    const formData = new FormData();
    formData.append("worker_id", workerId);
    formData.append("week", week);
    formData.append("type", type);
    formData.append("file", file);

    return await this.uploadFile(
      `${API_CONFIG.ENDPOINTS.DOCUMENTS}/upload`,
      formData,
    );
  }

  // Eliminar documento
  static async deleteDocument(documentId) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.DOCUMENTS}/${documentId}`,
      {
        method: "DELETE",
      },
    );
  }

  // Obtener estadísticas de documentos
  static async getDocumentStats() {
    return await this.request(`${API_CONFIG.ENDPOINTS.DOCUMENTS}/stats`);
  }

  // === MANUALS API ===

  // Obtener todos los manuales
  static async getManuals() {
    return await this.request(API_CONFIG.ENDPOINTS.MANUALS);
  }

  // Obtener manual específico
  static async getManual(manualId) {
    return await this.request(`${API_CONFIG.ENDPOINTS.MANUALS}/${manualId}`);
  }

  // Obtener manual activo
  static async getActiveManual() {
    return await this.request(`${API_CONFIG.ENDPOINTS.MANUALS}/active`);
  }

  // Cargar manual
  static async uploadManual(title, description, file, isActive = true) {
    const formData = new FormData();
    formData.append("title", title);
    formData.append("description", description);
    formData.append("is_active", isActive ? "1" : "0");
    formData.append("file", file);

    return await this.uploadFile(
      `${API_CONFIG.ENDPOINTS.MANUALS}/upload`,
      formData,
    );
  }

  // Activar manual
  static async activateManual(manualId) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.MANUALS}/${manualId}/activate`,
      {
        method: "PUT",
      },
    );
  }

  // Eliminar manual
  static async deleteManual(manualId) {
    return await this.request(`${API_CONFIG.ENDPOINTS.MANUALS}/${manualId}`, {
      method: "DELETE",
    });
  }

  // Descargar manual (método legacy usando ID)
  static getManualDownloadUrl(manualId) {
    return `${API_CONFIG.BASE_URL}${API_CONFIG.ENDPOINTS.MANUALS}/${manualId}/download`;
  }

  // Método preferido para descargar manual usando nombre de archivo
  static getManualDirectUrl(fileName) {
    // Construir URL directa sin usar la API
    const baseUrl = API_CONFIG.BASE_URL.replace("/api", ""); // https://delitrack-delipayroll.jbb2s5.easypanel.host/backend
    return `${baseUrl}/uploads/manuals/${fileName}`;
  }

  // Descargar documento específico (acceso directo a archivos)
  static getDocumentDownloadUrl(documentId, type) {
    // URL directa a los archivos en el servidor (método legacy)
    const baseUrl = API_CONFIG.BASE_URL.replace("/api", ""); // Remover /api del final
    return `${baseUrl}/uploads/documents/${documentId}_${type}.pdf`;
  }

  // Método preferido que usa el nombre real del archivo
  static getDocumentDirectUrl(fileName) {
    // Construir URL directa sin usar la API
    const baseUrl = API_CONFIG.BASE_URL.replace("/api", ""); // https://delitrack-delipayroll.jbb2s5.easypanel.host/backend
    return `${baseUrl}/uploads/documents/${fileName}`;
  }

  // Obtener estadísticas de manuales
  static async getManualStats() {
    return await this.request(`${API_CONFIG.ENDPOINTS.MANUALS}/stats`);
  }

  // === DASHBOARD API ===

  // Obtener resumen del dashboard
  static async getDashboardSummary() {
    return await this.request(`${API_CONFIG.ENDPOINTS.DASHBOARD}/summary`);
  }

  // Obtener estadísticas completas
  static async getDashboardStats() {
    return await this.request(`${API_CONFIG.ENDPOINTS.DASHBOARD}/stats`);
  }

  // Obtener actividad reciente
  static async getRecentActivity(limit = 10) {
    return await this.request(
      `${API_CONFIG.ENDPOINTS.DASHBOARD}/activity?limit=${limit}`,
    );
  }
}

// Funciones auxiliares para integrar con el código existente
class DelipayrollIntegration {
  // Migrar datos de localStorage al backend
  static async migrateLocalStorageToBackend() {
    try {
      // Migrar trabajadores
      const localWorkers = JSON.parse(
        localStorage.getItem("delipayroll_workers") || "[]",
      );
      for (const worker of localWorkers) {
        const workerData = {
          name: worker.name,
          address: worker.address,
          phone: worker.phone,
          email: worker.email,
          birthdate: worker.birthdate,
          position: worker.position,
          startDate: worker.startDate,
          emergencyContact: worker.emergencyContact,
          additionalInfo: worker.additionalInfo,
          status: worker.status,
        };
        await DelipayrollAPI.createWorker(workerData);
      }

      // Migrar manuales (solo metadatos, los archivos se deben cargar manualmente)
      const localManuals = JSON.parse(
        localStorage.getItem("delipayroll_manuals") || "[]",
      );
      console.log("Manuales locales encontrados:", localManuals.length);
      console.log(
        "Nota: Los archivos PDF de manuales deben cargarse manualmente desde la interfaz",
      );

      // Limpiar localStorage después de migrar
      localStorage.removeItem("delipayroll_workers");
      localStorage.removeItem("delipayroll_documents");
      localStorage.removeItem("delipayroll_manuals");

      return { success: true, message: "Migración completada exitosamente" };
    } catch (error) {
      console.error("Error en migración:", error);
      return { success: false, message: "Error durante la migración" };
    }
  }

  // Actualizar el dashboard con datos del backend
  static async updateDashboardFromBackend() {
    try {
      const summary = await DelipayrollAPI.getDashboardSummary();

      if (summary.success) {
        const data = summary.data;

        // Actualizar estadísticas
        const totalWorkersEl = document.getElementById("total-workers");
        const activeWorkersEl = document.getElementById("active-workers");
        const pendingDocsEl = document.getElementById("pending-documents");
        const weekUploadsEl = document.getElementById("this-week-uploads");

        if (totalWorkersEl)
          totalWorkersEl.textContent = data.stats.totalWorkers;
        if (activeWorkersEl)
          activeWorkersEl.textContent = data.stats.activeWorkers;
        if (pendingDocsEl)
          pendingDocsEl.textContent = data.stats.pendingDocuments;
        if (weekUploadsEl)
          weekUploadsEl.textContent = data.stats.documentsThisWeek;

        // Actualizar actividad reciente
        const activityEl = document.getElementById("recent-activity");
        if (activityEl && data.recentActivity) {
          activityEl.innerHTML = data.recentActivity
            .map(
              (activity) => `
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3">
                                <i class="bi bi-${this.getActivityIcon(activity.type)} text-primary fs-5"></i>
                            </div>
                            <div class="flex-grow-1">
                                <p class="mb-1">${activity.description}</p>
                                <small class="text-muted">${this.formatTimeAgo(activity.createdAt)}</small>
                            </div>
                        </div>
                    `,
            )
            .join("");
        }

        // Actualizar información de semana
        const currentWeekEl = document.getElementById("current-week");
        const currentDateEl = document.getElementById("current-date");

        if (currentWeekEl)
          currentWeekEl.textContent = this.formatWeekString(
            data.systemInfo.currentWeek,
          );
        if (currentDateEl)
          currentDateEl.textContent = new Date(
            data.systemInfo.currentDate,
          ).toLocaleDateString("es-ES");

        return { success: true };
      }

      return summary;
    } catch (error) {
      console.error("Error actualizando dashboard:", error);
      return { success: false, message: "Error al actualizar dashboard" };
    }
  }

  // Cargar trabajadores desde backend
  static async loadWorkersFromBackend() {
    try {
      const result = await DelipayrollAPI.getWorkers();

      if (result.success) {
        const tbody = document.getElementById("workers-tbody");
        const workerSelect = document.getElementById("worker-select");

        if (tbody) {
          tbody.innerHTML = result.data
            .map(
              (worker) => `
                        <tr>
                            <td>${worker.id}</td>
                            <td>${worker.name}</td>
                            <td>${worker.contractType}</td>
                            <td>${worker.position}</td>
                            <td>${worker.office}</td>
                            <td>${worker.phone}</td>
                            <td>${this.formatDate(worker.startDate)}</td>
                            <td>
                                <span class="badge ${worker.status === "active" ? "status-active" : "status-inactive"}">
                                    ${worker.status === "active" ? "Activo" : "Inactivo"}
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="editWorkerFromBackend('${worker.id}')" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deleteWorkerFromBackend('${worker.id}')" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `,
            )
            .join("");
        }

        // Actualizar selector de trabajadores
        if (workerSelect) {
          const activeWorkers = result.data.filter(
            (w) => w.status === "active",
          );
          workerSelect.innerHTML =
            '<option value="">Seleccione un trabajador...</option>' +
            activeWorkers
              .map(
                (worker) => `
                            <option value="${worker.id}">${worker.name} - ${worker.position}</option>
                        `,
              )
              .join("");
        }

        return result;
      }

      return result;
    } catch (error) {
      console.error("Error cargando trabajadores:", error);
      return { success: false, message: "Error al cargar trabajadores" };
    }
  }

  // Funciones auxiliares
  static getActivityIcon(type) {
    const icons = {
      worker: "person-plus",
      document: "file-earmark-arrow-up",
      manual: "book",
    };
    return icons[type] || "info-circle";
  }

  static formatTimeAgo(dateString) {
    const now = new Date();
    const date = new Date(dateString + "Z"); // Añadir Z para UTC
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) return "Hace un momento";
    if (diffMins < 60) return `Hace ${diffMins} minutos`;
    if (diffHours < 24) return `Hace ${diffHours} horas`;
    if (diffDays < 7) return `Hace ${diffDays} días`;
    return this.formatDate(dateString);
  }

  static formatDate(dateString) {
    if (!dateString) return "";
    return new Date(dateString).toLocaleDateString("es-ES");
  }

  static formatWeekString(weekString) {
    const [year, week] = weekString.split("-W");
    return `Semana ${week} de ${year}`;
  }
}

// Auto-inicialización cuando se carga la página
document.addEventListener("DOMContentLoaded", function () {
  // Verificar si el backend está disponible
  DelipayrollAPI.getDashboardSummary()
    .then((result) => {
      if (result.success) {
        console.log("✅ Backend conectado exitosamente");

        // Preguntar si migrar datos de localStorage
        const hasLocalData =
          localStorage.getItem("delipayroll_workers") ||
          localStorage.getItem("delipayroll_documents") ||
          localStorage.getItem("delipayroll_manuals");

        if (hasLocalData) {
          // if (confirm('Se detectaron datos locales. ¿Desea migrarlos al backend?')) {
          //     DelipayrollIntegration.migrateLocalStorageToBackend().then(result => {
          //         if (result.success) {
          //             alert('Migración completada. La página se recargará.');
          //             location.reload();
          //         } else {
          //             alert('Error en la migración: ' + result.message);
          //         }
          //     });
          // }
        }

        // Actualizar dashboard con datos del backend
        DelipayrollIntegration.updateDashboardFromBackend();
        DelipayrollIntegration.loadWorkersFromBackend();
      } else {
        console.warn("⚠️ Backend no disponible, usando modo local");
        // Continuar con funcionalidad localStorage
      }
    })
    .catch((error) => {
      console.warn("⚠️ Backend no disponible, usando modo local");
    });
});

// Funciones globales para integración con el frontend existente
async function saveWorkerToBackend(workerData) {
  const result = await DelipayrollAPI.createWorker(workerData);
  if (result.success) {
    DelipayrollIntegration.loadWorkersFromBackend();
    DelipayrollIntegration.updateDashboardFromBackend();
    showAlert("Trabajador guardado exitosamente", "success");
  } else {
    showAlert("Error: " + result.message, "error");
  }
  return result;
}

async function editWorkerFromBackend(workerId) {
  const result = await DelipayrollAPI.getWorker(workerId);
  if (result.success) {
    const worker = result.data;
    // Llenar formulario con datos del trabajador
    currentEditingWorker = workerId;
    fillWorkerForm(worker);
    showWorkerModal(workerId);
  }
}

async function deleteWorkerFromBackend(workerId) {
  if (confirm("¿Está seguro de que desea eliminar este trabajador?")) {
    const result = await DelipayrollAPI.deleteWorker(workerId);
    if (result.success) {
      DelipayrollIntegration.loadWorkersFromBackend();
      DelipayrollIntegration.updateDashboardFromBackend();
      showAlert("Trabajador eliminado exitosamente", "success");
    } else {
      showAlert("Error: " + result.message, "error");
    }
  }
}

// Export para uso en otros archivos
if (typeof module !== "undefined" && module.exports) {
  module.exports = { DelipayrollAPI, DelipayrollIntegration, API_CONFIG };
}
