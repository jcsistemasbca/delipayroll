// Delipayroll Dashboard - Main JavaScript File

// Global Variables
let workers = [];
let documents = [];
let manuals = [];
let workerFiles = [];
let currentEditingWorker = null;
let isBackendConnected = false;

// Initialize App
document.addEventListener("DOMContentLoaded", function () {
  // Check authentication first
  checkAuthentication();
});

// Check authentication status
function checkAuthentication() {
  const isAuthenticated = sessionStorage.getItem("delipayroll_auth");
  const loginTime = sessionStorage.getItem("delipayroll_login_time");

  if (!isAuthenticated || isAuthenticated !== "authenticated") {
    // Not authenticated, redirect to login
    window.location.href = "login.html";
    return;
  }

  // Check if session is expired (24 hours)
  if (loginTime) {
    const currentTime = new Date().getTime();
    const sessionDuration = currentTime - parseInt(loginTime);
    const maxSessionDuration = 24 * 60 * 60 * 1000; // 24 hours in milliseconds

    if (sessionDuration > maxSessionDuration) {
      // Session expired
      logout();
      return;
    }
  }

  // Authentication valid, initialize app
  initializeApp();
}

// Logout function
function logout() {
  sessionStorage.removeItem("delipayroll_auth");
  sessionStorage.removeItem("delipayroll_user");
  sessionStorage.removeItem("delipayroll_office");
  sessionStorage.removeItem("delipayroll_display_name");
  sessionStorage.removeItem("delipayroll_login_time");
  window.location.href = "login.html";
}

// Initialize App - Backend Only Mode
async function initializeApp() {
  try {
    // Verificar que jQuery y DataTables estén cargados
    if (typeof $ === "undefined") {
      console.error("jQuery no está cargado");
      showAlert("Error: jQuery no está cargado. Recargue la página.", "danger");
      return;
    }

    if (typeof $.fn.DataTable === "undefined") {
      console.error("DataTables no está cargado");
      showAlert(
        "Error: DataTables no está cargado. Recargue la página.",
        "danger",
      );
      return;
    }

    console.log("✅ Dependencias cargadas correctamente");

    // Try to connect to backend
    const result = await DelipayrollAPI.getDashboardSummary();

    if (result.success) {
      console.log("✅ Backend conectado exitosamente");
      isBackendConnected = true;
      await initializeWithBackend();
    } else {
      throw new Error("Backend no disponible");
    }
  } catch (error) {
    console.error(
      "❌ Backend no disponible - Sistema requiere conexión al servidor",
    );
    showAlert(
      "Error: No se puede conectar al servidor. Por favor revise su conexión.",
      "danger",
    );
    updateConnectionStatus(false);
  }
}

// Initialize with backend data
async function initializeWithBackend() {
  try {
    // Update connection status
    updateConnectionStatus(true);

    // Load data from backend
    const [workersResult, documentsResult, manualsResult] = await Promise.all([
      DelipayrollAPI.getWorkers(),
      DelipayrollAPI.getDocuments(),
      DelipayrollAPI.getManuals(),
    ]);

    console.log("initializeWithBackend: workersResult=", workersResult);
    console.log("initializeWithBackend: documentsResult=", documentsResult ? { success: documentsResult.success, len: Array.isArray(documentsResult.data) ? documentsResult.data.length : null } : documentsResult);
    console.log("initializeWithBackend: manualsResult=", manualsResult ? { success: manualsResult.success, len: Array.isArray(manualsResult.data) ? manualsResult.data.length : null } : manualsResult);

    if (workersResult.success) {
      // Aplicar filtro de oficina de forma robusta (insensible a mayúsculas y espacios)
      const currentOffice = sessionStorage.getItem("delipayroll_office");
      if (currentOffice) {
        const co = currentOffice.trim().toLowerCase();
        workers = workersResult.data.filter(
          (w) => (w.office || "").toString().trim().toLowerCase() === co,
        );
      } else {
        workers = workersResult.data;
      }
    }
    if (documentsResult.success) documents = documentsResult.data;
    if (manualsResult.success) manuals = manualsResult.data;

    await initializeDashboard();
  } catch (error) {
    console.error("Error inicializando con backend:", error);
    //showAlert("Error al cargar datos del servidor", "danger");
  }
}

// Update connection status indicator
function updateConnectionStatus(connected) {
  const statusEl = document.getElementById("connection-status");
  if (connected) {
    statusEl.innerHTML = `
            <span class="badge bg-success">
                <i class="bi bi-wifi"></i> Backend conectado
            </span>
        `;
  } else {
    statusEl.innerHTML = `
            <span class="badge bg-danger">
                <i class="bi bi-wifi-off"></i> Sin conexión al servidor
            </span>
        `;
  }
}

// Dashboard Functions
async function initializeDashboard() {
  // Update current date and week
  const now = new Date();
  document.getElementById("current-date").textContent =
    now.toLocaleDateString("es-ES");

  // Show current user and office
  const currentUser = sessionStorage.getItem("delipayroll_user") || "admin";
  const currentOffice = sessionStorage.getItem("delipayroll_office") || "";
  const displayName =
    sessionStorage.getItem("delipayroll_display_name") || "Administrador";

  document.getElementById("current-user").textContent = displayName;

  // Show office info if available
  if (currentOffice) {
    document.getElementById("current-office").textContent = currentOffice;
    document.getElementById("office-info").style.display = "block";

    // Update dashboard title to include office
    const dashboardTitle = document.querySelector(".navbar-brand");
    dashboardTitle.textContent = `Dashboard Administrativo - ${currentOffice}`;

    // Show office filter info in workers section
    document.getElementById("office-filter-name").textContent = currentOffice;
    document.getElementById("office-filter-info").style.display = "block";
  }

  // Load all data
  await updateDashboardStats();
  await loadWorkersTable();
  await loadDocumentsTable();
  await loadManualsTable();
  await loadWorkerSelect();
  setCurrentWeek();
  await loadCurrentManual();

  // Setup form handlers
  setupFormHandlers();

  // Load recent activity
  await loadRecentActivity();

  console.log("Delipayroll Dashboard initialized successfully");
}

async function updateDashboardStats() {
  const currentOffice = sessionStorage.getItem("delipayroll_office");

  if (isBackendConnected) {
    try {
      const result = await DelipayrollAPI.getDashboardSummary();
      if (result.success) {
        const data = result.data;

        // Filter stats by office if user has specific office
        if (currentOffice) {
          // Note: Backend should filter by office, for now we'll use existing data
          const officeWorkers = workers.filter(
            (w) => w.office === currentOffice,
          );
          const officeActiveWorkers = officeWorkers.filter(
            (w) => w.status === "active",
          );
          const officeDocuments = documents.filter((d) => {
            const worker = workers.find((w) => w.id === d.workerId);
            return worker && worker.office === currentOffice;
          });

          document.getElementById("total-workers").textContent =
            officeWorkers.length;
          document.getElementById("active-workers").textContent =
            officeActiveWorkers.length;

          const thisWeek = getCurrentWeekString();
          const thisWeekUploads = officeDocuments.filter(
            (d) => d.week === thisWeek,
          ).length;
          const pendingDocuments =
            officeWorkers.length * 3 - officeDocuments.length;

          document.getElementById("pending-documents").textContent = Math.max(
            0,
            pendingDocuments,
          );
          document.getElementById("this-week-uploads").textContent =
            thisWeekUploads;
        } else {
          // Show all data if no specific office
          document.getElementById("total-workers").textContent =
            data.stats.totalWorkers;
          document.getElementById("active-workers").textContent =
            data.stats.activeWorkers;
          document.getElementById("pending-documents").textContent =
            data.stats.pendingDocuments;
          document.getElementById("this-week-uploads").textContent =
            data.stats.documentsThisWeek;
        }
        return;
      }
    } catch (error) {
      console.error("Error loading dashboard stats from backend:", error);
    }
  }

  // Fallback to localStorage calculation
  let relevantWorkers = workers;
  if (currentOffice) {
    relevantWorkers = workers.filter((w) => w.office === currentOffice);
  }

  const totalWorkers = relevantWorkers.length;
  const activeWorkers = relevantWorkers.filter(
    (w) => w.status === "active",
  ).length;
  const thisWeek = getCurrentWeekString();

  let relevantDocuments = documents;
  if (currentOffice) {
    relevantDocuments = documents.filter((d) => {
      const worker = workers.find((w) => w.id === d.workerId);
      return worker && worker.office === currentOffice;
    });
  }

  const thisWeekUploads = relevantDocuments.filter(
    (d) => d.week === thisWeek,
  ).length;
  const pendingDocuments = totalWorkers * 3 - relevantDocuments.length; // Assuming 3 docs per worker per week

  document.getElementById("total-workers").textContent = totalWorkers;
  document.getElementById("active-workers").textContent = activeWorkers;
  document.getElementById("pending-documents").textContent = Math.max(
    0,
    pendingDocuments,
  );
  document.getElementById("this-week-uploads").textContent = thisWeekUploads;
}

function loadRecentActivity() {
  const activityContainer = document.getElementById("recent-activity");
  const activities = [];

  // Add recent worker registrations
  const recentWorkers = workers.slice(-3).reverse();
  recentWorkers.forEach((worker) => {
    activities.push({
      type: "worker",
      message: `Nuevo trabajador registrado: ${worker.name}`,
      time: worker.createdAt || new Date().toISOString(),
      icon: "bi-person-plus",
    });
  });

  // Add recent document uploads
  const recentDocs = documents.slice(-3).reverse();
  recentDocs.forEach((doc) => {
    const worker = workers.find((w) => w.id === doc.workerId);
    activities.push({
      type: "document",
      message: `Documentos cargados para ${worker ? worker.name : "Trabajador"} - Semana ${doc.week}`,
      time: doc.uploadedAt || new Date().toISOString(),
      icon: "bi-file-earmark-arrow-up",
    });
  });

  // Sort by time
  activities.sort((a, b) => new Date(b.time) - new Date(a.time));

  if (activities.length === 0) {
    activityContainer.innerHTML =
      '<p class="text-muted">No hay actividad reciente</p>';
    return;
  }

  activityContainer.innerHTML = activities
    .slice(0, 5)
    .map(
      (activity) => `
        <div class="d-flex align-items-center mb-3">
            <div class="me-3">
                <i class="bi ${activity.icon} text-primary fs-5"></i>
            </div>
            <div class="flex-grow-1">
                <p class="mb-1">${activity.message}</p>
                <small class="text-muted">${formatTimeAgo(activity.time)}</small>
            </div>
        </div>
    `,
    )
    .join("");
}

// Navigation Functions
function showSection(sectionName) {
  // Hide all sections
  document.querySelectorAll(".content-section").forEach((section) => {
    section.style.display = "none";
  });

  // Show selected section
  document.getElementById(`${sectionName}-section`).style.display = "block";

  // Update active nav link
  document.querySelectorAll(".sidebar .nav-link").forEach((link) => {
    link.classList.remove("active");
  });
  if (event && event.target) {
    event.target.classList.add("active");
  }

  // Update page title
  const titles = {
    dashboard: "Dashboard",
    workers: "Registro de Trabajadores",
    documents: "Cargue de Soportes",
    manual: "Manual de la Empresa",
    certificados: "Documentos Individuales",
  };

  document.querySelector(".navbar-brand").textContent =
    titles[sectionName] || "Dashboard Administrativo";

  // Cargar datos específicos de la sección
  setTimeout(() => {
    switch (sectionName) {
      case "workers":
        loadWorkersTable();
        break;
      case "documents":
        loadDocumentsTable();
        loadWorkerSelect();
        setCurrentWeek();
        break;
      case "manual":
        loadManualsTable();
        loadCurrentManual();
        break;
      case "certificados":
        loadWorkerSelect(); // Para poblar el selector
        loadWorkerFilesTable();
        break;
      case "dashboard":
        updateDashboardStats();
        loadRecentActivity();
        break;
    }
  }, 100);
}

function toggleSidebar() {
  const sidebar = document.getElementById("sidebar");
  const mainContent = document.querySelector(".main-content");

  if (window.innerWidth <= 768) {
    sidebar.classList.toggle("show");
  } else {
    sidebar.classList.toggle("collapsed");
    mainContent.classList.toggle("full-width");
  }
}

// Worker Management Functions
function showWorkerModal(workerId = null) {
  currentEditingWorker = workerId;
  const modal = new bootstrap.Modal(document.getElementById("workerModal"));
  const modalTitle = document.getElementById("workerModalTitle");
  const currentOffice = sessionStorage.getItem("delipayroll_office");

  if (workerId) {
    const worker = workers.find((w) => w.id === workerId);
    if (worker) {
      modalTitle.textContent = "Editar Trabajador";
      fillWorkerForm(worker);
    }
  } else {
    modalTitle.textContent = "Nuevo Trabajador";
    document.getElementById("worker-form").reset();

    // Pre-select current user's office and disable the field
    if (currentOffice) {
      document.getElementById("worker-office").value = currentOffice;
      //document.getElementById('worker-office').disabled = true;
    }
  }

  modal.show();
}

function showWorkerModalEmail(workerId = null) {
  currentEditingWorker = workerId;

  if (workerId) {
    const worker = workers.find((w) => w.id === workerId);
    if (worker) {
      console.log(worker);
      //envia correo

      emailt = worker.email;
      namet = worker.name;
      tipot = worker.type_contract;

      fetch(
        "https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/enviar_email.php",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            worker_id: worker.id,
            tipo_contrato: tipot,
            email: emailt,
            name: namet,
          }),
        },
      )
        .then((response) => response.json())
        .then((data) => {
          console.log("Respuesta del servidor:", data);
          if (data.success) {
            alert("Email con código y link de acceso enviado.");
          } else {
            alert("Error al enviar el email", data);
          }
        });
    }
  }
}

function fillWorkerForm(worker) {
  const currentOffice = sessionStorage.getItem("delipayroll_office");

  console.log('Datos del trabajador:', worker);

  document.getElementById("worker-name").value = worker.name || "";
  document.getElementById("worker-document").value = worker.document || "";
  document.getElementById("worker-address").value = worker.address || "";
  document.getElementById("worker-phone").value = worker.phone || "";
  document.getElementById("worker-email").value = worker.email || "";
  document.getElementById("worker-birthdate").value = worker.birthdate || "";
  document.getElementById("worker-position").value = worker.position || "";
  document.getElementById("worker-contract-type").value =
    worker.type_contract || "Empleado";
  document.getElementById("worker-startdate").value = worker.startDate || "";
  document.getElementById("worker-office").value =
    worker.office || currentOffice || "Dallas";
  document.getElementById("worker-emergency").value =
    worker.emergencyContact || "";
  document.getElementById("worker-additional").value =
    worker.additionalInfo || "";

    document.getElementById('worker-hourly-rate').value = worker.hourly_rate || '0.00';
    document.getElementById('worker-overtime-rate').value = worker.overtime_rate || '0.00';
    
    

  // Disable office field if editing and user has specific office
  if (currentOffice && worker.office === currentOffice) {
    //document.getElementById('worker-office').disabled = true;
  }
}

async function saveWorker() {
  const form = document.getElementById("worker-form");
  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }

  const workerData = {
    name: document.getElementById("worker-name").value,
    document: $("#worker-document").val(),
    address: document.getElementById("worker-address").value,
    phone: document.getElementById("worker-phone").value,
    email: document.getElementById("worker-email").value,
    birthdate: document.getElementById("worker-birthdate").value,
    position: document.getElementById("worker-position").value,
    type_contract: document.getElementById("worker-contract-type").value,
    start_date: document.getElementById("worker-startdate").value,
    office: document.getElementById("worker-office").value,
    emergencyContact: document.getElementById("worker-emergency").value,
    additionalInfo: document.getElementById("worker-additional").value,
    hourly_rate: document.getElementById('worker-hourly-rate').value,
    overtime_rate: document.getElementById('worker-overtime-rate').value,
        
    status: "active",
  };

  try {
    let result;

    if (currentEditingWorker) {
      // Update existing worker
      result = await DelipayrollAPI.updateWorker(
        currentEditingWorker,
        workerData,
      );
    } else {
      // Add new worker
      console.log("workerData", workerData);
      result = await DelipayrollAPI.createWorker(workerData);
    }

    if (result.success) {
      await loadWorkersTable();
      await loadWorkerSelect();
      await updateDashboardStats();
      showAlert(
        currentEditingWorker
          ? "Trabajador actualizado exitosamente"
          : "Trabajador registrado exitosamente",
        "success",
      );

      // Close modal
      bootstrap.Modal.getInstance(
        document.getElementById("workerModal"),
      ).hide();
    } else {
      showAlert("Error: " + result.message, "danger");
      console.error("Error al guardar trabajador:", result);
    }
  } catch (error) {
    console.error("Error saving worker:", error);
    showAlert("Error de conexión con el servidor", "danger");
  }
}

async function deleteWorker(workerId) {
  if (
    confirm(
      "¿Está seguro de que desea eliminar este trabajador? Esta acción no se puede deshacer.",
    )
  ) {
    try {
      const result = await DelipayrollAPI.deleteWorker(workerId);
      if (result.success) {
        await loadWorkersTable();
        await loadWorkerSelect();
        await updateDashboardStats();
        showAlert("Trabajador eliminado exitosamente", "success");
      } else {
        showAlert("Error: " + result.message, "danger");
      }
    } catch (error) {
      console.error("Error deleting worker:", error);
      showAlert("Error de conexión con el servidor", "danger");
    }
  }
}

async function toggleWorkerStatus(workerId) {
  const worker = workers.find((w) => w.id === workerId);
  if (worker) {
    const newStatus = worker.status === "active" ? "inactive" : "active";

    try {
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
        status: newStatus,
      };

      const result = await DelipayrollAPI.updateWorker(workerId, workerData);
      if (result.success) {
        await loadWorkersTable();
        await updateDashboardStats();
        showAlert("Estado del trabajador actualizado", "success");
      } else {
        showAlert("Error: " + result.message, "danger");
      }
    } catch (error) {
      console.error("Error updating worker status:", error);
      showAlert("Error de conexión con el servidor", "danger");
    }
  }
}

async function loadWorkersTable() {
  try {
    showLoadingIndicator("workers-section");
    const result = await DelipayrollAPI.getWorkers();
    console.debug("loadWorkersTable: result=", result);
    if (result.success) {
      const currentOffice = sessionStorage.getItem("delipayroll_office");
      if (currentOffice) {
        const co = currentOffice.trim().toLowerCase();
        workers = result.data.filter(
          (worker) => (worker.office || "").toString().trim().toLowerCase() === co,
        );
      } else {
        workers = result.data;
      }
    }
  } catch (error) {
    console.error("Error loading workers from backend:", error);
    showAlert("Error al cargar trabajadores", "danger");
    hideLoadingIndicator("workers-section");
    return;
  }

  if ($.fn.DataTable.isDataTable("#workers-table")) {
    $("#workers-table").DataTable().clear().destroy();
  }

  const tbody = document.getElementById("workers-tbody");
  if (!tbody) {
    console.error("Tbody de workers-table no encontrado");
    hideLoadingIndicator("workers-section");
    return;
  }

  // Información de depuración adicional
  const currentOffice = sessionStorage.getItem("delipayroll_office");
  console.debug("loadWorkersTable: currentOffice=", currentOffice);
  console.debug("loadWorkersTable: workers length (before rendering)=", workers ? workers.length : 0);

  tbody.innerHTML = ""; // Limpiar tbody antes de poblar

  if (workers.length === 0) {
    tbody.innerHTML = `<tr><td colspan="10" class="text-center text-muted">No hay trabajadores registrados</td></tr>`;
    hideLoadingIndicator("workers-section");
    return;
  }

  const contractBaseUrl = `https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/uploads/contracts/`;

  tbody.innerHTML = workers
    .map(
      (worker) => `
        <tr>
            <td>${worker.id || "N/A"}</td>
            <td>${worker.name || "N/A"}</td>
            <td>${worker.type_contract || "N/A"}</td>
            <td>${worker.position || "N/A"}</td>
            
            <td>${worker.phone || "N/A"}</td>
            <td>${formatDate(worker.startDate) || "N/A"}</td>
            <td>
                <span class="badge ${worker.status === "active" ? "status-active" : "status-inactive"}">
                    ${worker.status === "active" ? "Activo" : "Inactivo"}
                </span>
            </td>
            <td>
                ${worker.contract_status === "Firmado"
          ? `<div class="d-flex align-items-center justify-content-center">
                                  <span class="badge status-active">Firmado</span>
                                  <a href="javascript:void(0)" onclick="openContract('${worker.id}')" class="btn btn-outline-success btn-sm ms-2" title="Ver Contrato">
                                        <i class="bi bi-download"></i>
                                    </a>
                              </div>`
          : '<span class="badge status-inactive">Sin firmar</span>'
        }
            </td>
            <td>
                ${worker.progseg_status === "Firmado"
          ? `<div class="d-flex align-items-center justify-content-center">
                                  <span class="badge status-active">Firmado</span>
                                  <a href="javascript:void(0)" onclick="openProgseg('${worker.id}','${worker.type_contract}')" class="btn btn-outline-success btn-sm ms-2" title="Ver Formato">
                                        <i class="bi bi-download"></i>
                                    </a>
                              </div>`
          : '<span class="badge status-inactive">Sin firmar</span>'
        }
            </td>
            <td>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary" onclick="showWorkerModal('${worker.id}')" title="Editar"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-outline-success" onclick="showWorkerModalEmail('${worker.id}')" title="Enviar Email">M</button>
                    <button class="btn btn-outline-warning" onclick="toggleWorkerStatus('${worker.id}')" title="Cambiar estado"><i class="bi bi-toggle-${worker.status === "active" ? "on" : "off"}"></i></button>
                    <button class="btn btn-outline-danger" onclick="deleteWorker('${worker.id}')" title="Eliminar"><i class="bi bi-trash"></i></button>
                </div>
            </td>
        </tr>
    `,
    )
    .join("");

  setTimeout(() => {
    initializeWorkersDataTable();
    hideLoadingIndicator("workers-section");
  }, 100);
}

// Agregar esta función
function openContract(workerId) {
  const url = `https://delitrack-delipayroll.jbb2s5.easypanel.host/contrato.html?worker_id=${workerId}`;
  window.open(url, "_blank").focus();
}

function openProgseg(a, b) {
  workerId = a;
  tipo_contrato = b;

  if (tipo_contrato == 'Empleado') {
    url = `https://delitrack-delipayroll.jbb2s5.easypanel.host/prog_prev_acc.html?worker_id=${workerId}`;
  } else {
    url = `https://delitrack-delipayroll.jbb2s5.easypanel.host/prog_prev_acc_c.html?worker_id=${workerId}`;
  }

  window.open(url, "_blank").focus();
}

function initializeWorkersDataTable() {
  try {
    if (typeof $ === "undefined" || typeof $.fn.DataTable === "undefined") {
      console.error("jQuery o DataTables no están cargados");
      return;
    }

    $("#workers-table").DataTable({
      responsive: true,
      pageLength: 10,
      lengthMenu: [
        [10, 25, 50, -1],
        [10, 25, 50, "Todos"],
      ],
      order: [[1, "asc"]],
      language: {
        /* ... tu configuración de idioma ... */
      },
      dom:
        '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
        '<"row"<"col-sm-12 col-md-12"B>>' +
        '<"row"<"col-sm-12"tr>>' +
        '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
      buttons: [
        {
          extend: "excel",
          text: '<i class="bi bi-file-earmark-excel"></i> Excel',
          className: "btn btn-success btn-sm me-2",
          exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }, // CORREGIDO
        },
        {
          extend: "pdf",
          text: '<i class="bi bi-file-earmark-pdf"></i> PDF',
          className: "btn btn-danger btn-sm me-2",
          exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }, // CORREGIDO
        },
        {
          extend: "print",
          text: '<i class="bi bi-printer"></i> Imprimir',
          className: "btn btn-sm",
          exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }, // CORREGIDO
        },
      ],
      columnDefs: [
        {
          responsivePriority: 1,
          targets: 9, // CORREGIDO: El índice de acciones ahora es 9
          orderable: false,
          searchable: false,
          className: "text-center",
        },
        {
          targets: [2, 4, 7, 8], // CORREGIDO: Índices para insignias y botones
          orderable: false,
          className: "text-center",
        },
      ],
      initComplete: function () {
        console.log("DataTable inicializado correctamente");
        $("#workers-table").addClass("table-hover");
      },
    });
  } catch (error) {
    console.error("Error inicializando DataTable:", error);
    showAlert("Error al inicializar la tabla. Recargue la página.", "warning");
  }
}

// Document Management Functions
// Document Management Functions
function loadWorkerSelect() {
  const select = document.getElementById("worker-select");
  const selectIndividual = document.getElementById("worker-select-individual"); // 1. Definimos el nuevo selector aquí
  const currentOffice = sessionStorage.getItem("delipayroll_office");

  // Filter workers by office and active status
  let filteredWorkers = workers.filter((w) => w.status === "active");
  if (currentOffice) {
    filteredWorkers = filteredWorkers.filter((w) => w.office === currentOffice);
  }

  // 2. Creamos el HTML de las opciones UNA SOLA VEZ
  const optionsHtml =
    '<option value="">Seleccione un trabajador...</option>' +
    filteredWorkers
      .map(
        (worker) => `
            <option value="${worker.id}">${worker.name} - ${worker.position}</option>
        `,
      )
      .join("");

  // 3. Asignamos el HTML a ambos selectores
  select.innerHTML = optionsHtml;
  
  // Verificamos si el nuevo selector existe en la sección actual
  if (selectIndividual) { 
    selectIndividual.innerHTML = optionsHtml;
  }
}

function setCurrentWeek() {
  const weekInput = document.getElementById("week-select");
  const currentWeek = getCurrentWeekString();
  weekInput.value = currentWeek;
  document.getElementById("current-week").textContent =
    formatWeekString(currentWeek);

    // Verificar estado de la semana actual al cargar
  checkWeekStatus(currentWeek);
}

// NUEVA FUNCIÓN: Actualiza el texto del indicador de estado
function updateWeekStatusIndicator(estado) {
    const statusEl = document.getElementById("week-status-indicator");
    if (!statusEl) return;

    if (estado === 'activo') {
        statusEl.innerHTML = `<span class="text-success fw-bold">Visible</span>`;
    } else {
        // Estado es null o cualquier otra cosa
        statusEl.innerHTML = `<span class="text-danger fw-bold">Oculta</span>`;
    }
}

// NUEVA FUNCIÓN: Verifica el estado de la semana con la API
async function checkWeekStatus(week_year) {
    const statusEl = document.getElementById("week-status-indicator");
    if (!week_year) {
        updateWeekStatusIndicator(null); // Por defecto oculta si no hay semana
        return;
    }
    
    // Muestra "cargando"
    if (statusEl) {
         statusEl.innerHTML = `<span class="text-muted">...</span>`;
    }

    try {
        // Usamos la URL base de tus otras funciones y la nueva API
        const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/get_week_status.php?week_year=${week_year}`);
        
        if (!response.ok) {
            throw new Error('Error en la respuesta de la API');
        }
        
        const data = await response.json();
        
        if (data.success) {
            updateWeekStatusIndicator(data.estado);
        } else {
            updateWeekStatusIndicator(null); // Fallback a Oculta
        }
    } catch (error) {
        console.error("Error al verificar estado de la semana:", error);
        updateWeekStatusIndicator(null); // Fallback a Oculta en caso de error
    }
}

async function ActivarSoportes(){
  const weekInput = document.getElementById("week-select");
  console.log('Semana seleccionada:', weekInput.value);
  try {
      const response = await fetch('https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/activar_soportes.php', {
        method: "POST",
        body: JSON.stringify({ week: weekInput.value }),
        headers: {
          "Content-Type": "application/json"
        }
      });

      const data = await response.json();

      if (data.status === "success") {
        showAlert("Soportes activados correctamente.", "success");
        updateWeekStatusIndicator('activo'); 
        return;
      } else {
       showAlert("Error al activar soportes.", "warning");
        return;
      }
    } catch (error) {
      console.error("Error al activar soportes: ", error);
      showAlert("Error al activar soportes.", "warning");
        return;
    }
}

async function OcultarSoportes(){
  const weekInput = document.getElementById("week-select");
  console.log('Semana seleccionada:', weekInput.value);
  try {
      const response = await fetch('https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/ocultar_soportes.php', {
        method: "POST",
        body: JSON.stringify({ week: weekInput.value }),
        headers: {
          "Content-Type": "application/json"
        }
      });

      const data = await response.json();

      if (data.status === "success") {
        showAlert("Soportes ocultados correctamente.", "success");
        updateWeekStatusIndicator(null); 
        return;
      } else {
       showAlert("Error al ocultar soportes.", "warning");
        return;
      }
    } catch (error) {
      console.error("Error al ocultar soportes: ", error);
      showAlert("Error al ocultar soportes.", "warning");
        return;
    }
}

function setupFormHandlers() {
  // Añadir manejadores sólo si los elementos existen en el DOM.
  // Esto evita errores cuando la misma librería se utiliza en páginas que
  // no contienen todos los formularios (por ejemplo, partes del panel).

  // Timecard CSV
  const timecardForm = document.getElementById("timecard-form");
  if (timecardForm) {
    timecardForm.addEventListener("submit", function (e) {
      e.preventDefault();
      uploadTimecardCSV();
    });
  } else {
    console.warn("setupFormHandlers: 'timecard-form' no encontrado, se omite el handler.");
  }

  // // Summary
  // const summaryForm = document.getElementById("summary-form");
  // if (summaryForm) {
  //   summaryForm.addEventListener("submit", function (e) {
  //     e.preventDefault();
  //     uploadDocument("summary");
  //   });
  // } else {
  //   console.warn("setupFormHandlers: 'summary-form' no encontrado, se omite el handler.");
  // }

  // // Payment
  // const paymentForm = document.getElementById("payment-form");
  // if (paymentForm) {
  //   paymentForm.addEventListener("submit", function (e) {
  //     e.preventDefault();
  //     uploadDocument("payment");
  //   });
  // } else {
  //   console.warn("setupFormHandlers: 'payment-form' no encontrado, se omite el handler.");
  // }

  // Manual
  const manualForm = document.getElementById("manual-form");
  if (manualForm) {
    manualForm.addEventListener("submit", function (e) {
      e.preventDefault();
      uploadManual();
    });
  } else {
    console.warn("setupFormHandlers: 'manual-form' no encontrado, se omite el handler.");
  }

  const individualForm = document.getElementById("upload-individual-form");
  if (individualForm) {
    individualForm.addEventListener("submit", function (e) {
      e.preventDefault();
      handleIndividualUpload(e); // Crearemos esta función
    });
  }

  // AÑADIDO: Event listener para el selector de semana
  const weekSelect = document.getElementById("week-select");
  if (weekSelect) {
    weekSelect.addEventListener("change", function() {
        checkWeekStatus(this.value);
    });
  } else {
    console.warn("setupFormHandlers: 'week-select' no encontrado, se omite el handler.");
  }
}

// NUEVA FUNCIÓN: Para subir el archivo CSV de la tarjeta de horas
async function uploadTimecardCSV() {
    const workerId = document.getElementById("worker-select").value;
    const week = document.getElementById("week-select").value;

    if (!workerId || !week) {
        showAlert("Por favor seleccione un trabajador y una semana.", "warning");
        return;
    }

    const fileInput = document.getElementById("timecard-csv");
    const file = fileInput.files[0];

    if (!file) {
        showAlert("Por favor seleccione un archivo CSV.", "warning");
        return;
    }

    if (!file.name.toLowerCase().endsWith('.csv')) {
        showAlert("Solo se permiten archivos CSV para la Tarjeta de Horas.", "warning");
        return;
    }

    const submitButton = fileInput.closest("form").querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Cargando...';

    const formData = new FormData();
    formData.append("worker_id", workerId);
    formData.append("week_year", week);
    formData.append("timecard_csv", file);

    try {
        // SOLUCIÓN: Usar el método uploadFile de la clase DelipayrollAPI
        const result = await DelipayrollAPI.uploadFile(API_CONFIG.ENDPOINTS.TIMECARD, formData);

        if (result.success) {
            showAlert(result.message || "Tarjeta de horas importada correctamente.", "success");
            fileInput.value = ""; 
        } else {
            showAlert(`Error: ${result.message}`, "danger");
        }
    } catch (error) {
        console.error("Error al subir el archivo CSV:", error);
        showAlert("Error de conexión al intentar subir el archivo.", "danger");
    } finally {
        submitButton.disabled = false;
        submitButton.innerHTML = '<i class="bi bi-upload"></i> Cargar Tarjeta de Horas';
    }
}

async function uploadDocument(type) {
  const workerId = document.getElementById("worker-select").value;
  const week = document.getElementById("week-select").value;

  if (!workerId) {
    showAlert("Por favor seleccione un trabajador", "warning");
    return;
  }

  if (!week) {
    showAlert("Por favor seleccione una semana", "warning");
    return;
  }

  const fileInput = document.getElementById(`${type}-pdf`);
  const file = fileInput.files[0];

  if (!file) {
    showAlert("Por favor seleccione un archivo PDF", "warning");
    return;
  }

  if (file.type !== "application/pdf") {
    showAlert("Solo se permiten archivos PDF", "warning");
    return;
  }

  // Mostrar indicador de carga
  const submitButton = fileInput
    .closest("form")
    .querySelector('button[type="submit"]');
  const originalText = submitButton.textContent;
  submitButton.disabled = true;
  submitButton.textContent = "Cargando...";

  try {
    // Subir documento al servidor
    const result = await DelipayrollAPI.uploadDocument(
      workerId,
      week,
      type,
      file,
    );

    if (result.success) {
      // Actualizar tabla de documentos y estadísticas
      await loadDocumentsTable();
      await updateDashboardStats();

      // Limpiar campo de archivo
      fileInput.value = "";

      const typeNames = {
        timecard: "Tarjeta de horas",
        summary: "Resumen de horas",
        payment: "Comprobante de pago",
      };

      showAlert(`${typeNames[type]} cargado exitosamente`, "success");
    } else {
      showAlert("Error al cargar documento: " + result.message, "danger");
    }
  } catch (error) {
    console.error("Error uploading document:", error);
    showAlert("Error de conexión con el servidor", "danger");
  } finally {
    // Restaurar botón
    submitButton.disabled = false;
    submitButton.textContent = originalText;
  }
}

async function loadDocumentsTable() {
  try {
    // Cargar documentos desde el backend
    const result = await DelipayrollAPI.getDocuments();

    console.log('DAtos de documentos cargados:', result);

    if (result.success) {
      const currentOffice = sessionStorage.getItem("delipayroll_office");

      // Filter documents by office if user has specific office
      if (currentOffice) {
        documents = result.data.filter((doc) => {
          const worker = workers.find((w) => w.id === doc.workerId);
          return worker && worker.office === currentOffice;
        });
      } else {
        documents = result.data;
      }
    }
  } catch (error) {
    console.error("Error loading documents from backend:", error);
  }

  const tbody = document.getElementById("documents-tbody");

  if (documents.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="7" class="text-center text-muted">No hay documentos cargados</td></tr>';
    return;
  }

  tbody.innerHTML = documents
    .map((doc) => {
      const worker = workers.find((w) => w.id === doc.workerId);
      return `
            <tr>
                <td>${worker ? worker.name : doc.workerName || "Trabajador no encontrado"}</td>
                <td>${formatWeekString(doc.week)}</td>
                <td>
                    
                    ${doc.week // NUEVO: Verifica si hay datos en la tabla registros_horas (añadiremos esta propiedad al doc)
                        ? `<div class="pdf-actions">
                            <button class="btn btn-outline-info btn-sm " onclick="generateTimecardReport('${doc.workerId}', '${doc.week}')" title="Generar y Ver Reporte de Horas">
                                <i class="bi bi-eye"></i> 
                            </button>
                        </div>`
                        : (!doc.timecard ? '<span class="badge bg-secondary">Pendiente</span>' : '') // Si no hay ni PDF ni datos CSV, muestra "Pendiente"
                    }
                </td>
                <td>
                    ${doc.summary
                        ? `<div class="pdf-actions">
                            <span class="badge bg-success">✓ ${doc.summary.fileName}</span>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary btn-sm" onclick="viewPDF('${doc.id}', 'summary')" title="Ver PDF">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-outline-success btn-sm" onclick="downloadPDF('${doc.id}', 'summary')" title="Descargar PDF">
                                    <i class="bi bi-download"></i>
                                </button>
                            </div>
                        </div>`
                        : (doc.week 
                            ? `<div class="pdf-actions">
                                <button class="btn btn-outline-info btn-sm" onclick="generateSummaryReport('${doc.workerId}', '${doc.week}')" title="Generar Reporte de Resumen Semanal">
                                    <i class="bi bi-file-earmark-text"></i>
                                </button>
                              </div>`
                            : '<span class="badge bg-secondary">Pendiente</span>')
                    }
                </td>
                <td>${doc.payment
          ? `<div class="pdf-actions">
                        <span class="badge bg-success">✓ ${doc.payment.fileName}</span>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary btn-sm" onclick="viewPDF('${doc.id}', 'payment')" title="Ver PDF">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-outline-success btn-sm" onclick="downloadPDF('${doc.id}', 'payment')" title="Descargar PDF">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>`
          : '<span class="badge bg-secondary">Pendiente</span>'
        }</td>
                <td>${formatDate(doc.uploadedAt)}</td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info" onclick="viewDocument('${doc.id}')" title="Ver detalles">
                            <i class="bi bi-info-circle"></i>
                        </button>
                        <button class="btn btn-outline-danger" onclick="deleteDocument('${doc.id}')" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    })
    .join("");
}

async function deleteDocument(docId) {
  if (
    confirm("¿Está seguro de que desea eliminar este registro de documentos?")
  ) {
    try {
      const result = await DelipayrollAPI.deleteDocument(docId);

      if (result.success) {
        await loadDocumentsTable();
        await updateDashboardStats();
        showAlert("Documentos eliminados exitosamente", "success");
      } else {
        showAlert("Error al eliminar documento: " + result.message, "danger");
      }
    } catch (error) {
      console.error("Error deleting document:", error);
      showAlert("Error de conexión con el servidor", "danger");
    }
  }
}

function viewDocument(docId) {
  const doc = documents.find((d) => d.id === docId);
  const worker = workers.find((w) => w.id === doc.workerId);

  if (!doc) return;

  let details = `
        <strong>Trabajador:</strong> ${worker ? worker.name : doc.workerName || "No encontrado"}<br>
        <strong>Semana:</strong> ${formatWeekString(doc.week)}<br>
        <strong>Fecha de carga:</strong> ${formatDate(doc.uploadedAt)}<br><br>
        <strong>Documentos:</strong><br>
    `;

  if (doc.timecard) {
    details += `• Tarjeta de horas: ${doc.timecard.fileName} (${formatFileSize(doc.timecard.fileSize)})<br>`;
  }
  if (doc.summary) {
    details += `• Resumen: ${doc.summary.fileName} (${formatFileSize(doc.summary.fileSize)})<br>`;
  }
  if (doc.payment) {
    details += `• Comprobante: ${doc.payment.fileName} (${formatFileSize(doc.payment.fileSize)})<br>`;
  }

  showAlert(details, "info", "Detalles del Documento");
}

// Manual Management Functions
async function uploadManual() {
  const title = document.getElementById("manual-title").value;
  const description = document.getElementById("manual-description").value;
  const fileInput = document.getElementById("manual-pdf");
  const file = fileInput.files[0];

  if (!title.trim()) {
    showAlert("Por favor ingrese un título para el manual", "warning");
    return;
  }

  if (!file) {
    showAlert("Por favor seleccione un archivo PDF", "warning");
    return;
  }

  if (file.type !== "application/pdf") {
    showAlert("Solo se permiten archivos PDF", "warning");
    return;
  }

  // Mostrar indicador de carga
  const submitButton = fileInput
    .closest("form")
    .querySelector('button[type="submit"]');
  const originalText = submitButton.textContent;
  submitButton.disabled = true;
  submitButton.textContent = "Cargando...";

  try {
    // Subir manual al servidor
    const result = await DelipayrollAPI.uploadManual(
      title.trim(),
      description.trim(),
      file,
      true,
    );

    if (result.success) {
      // Actualizar tablas y datos
      await loadManualsTable();
      await loadCurrentManual();

      // Reset form
      document.getElementById("manual-form").reset();

      showAlert("Manual cargado exitosamente", "success");
    } else {
      showAlert("Error al cargar manual: " + result.message, "danger");
    }
  } catch (error) {
    console.error("Error uploading manual:", error);
    showAlert("Error de conexión con el servidor", "danger");
  } finally {
    // Restaurar botón
    submitButton.disabled = false;
    submitButton.textContent = originalText;
  }
}

/**
 * Maneja la subida del formulario de archivos individuales.
 * @param {Event} e 
 */
async function handleIndividualUpload(e) {
    e.preventDefault();
    
    const select = document.getElementById('worker-select-individual');
    const documentType = document.getElementById('document-type-input').value;
    const fileInput = document.getElementById('individual-file-input');
    
    // 1. Obtenemos los datos del formulario
    const workerId = select.value;
    const selectedOptionText = select.options[select.selectedIndex].text;
    const workerName = selectedOptionText.split(' - ')[0]; // Extrae "Juan Perez" de "Juan Perez - Cargo"
    const office = sessionStorage.getItem("delipayroll_office"); // La oficina actual
    
    if (!workerId || !documentType || fileInput.files.length === 0) {
        showAlert('Por favor, complete todos los campos.', 'warning');
        return;
    }
    
    if (!office) {
        showAlert('Error: No se pudo identificar la oficina. Recargue la página.', 'danger');
        return;
    }

    const file = fileInput.files[0];
    
    const submitButton = document.querySelector('#upload-individual-form button[type="submit"]');
    const originalText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Cargando...';

    try {
        // 2. Enviamos todos los datos a la API
        const result = await DelipayrollAPI.uploadIndividualDocument(workerId, workerName, office, documentType, file);
        
        if (result.success) {
            showAlert(result.message || 'Archivo subido exitosamente.', 'success');
            document.getElementById('upload-individual-form').reset();
            await loadWorkerFilesTable(); // Recargar la tabla
        } else {
            // showAlert("Error: " + (result.message || "Error desconocido"), "danger");
            showAlert(result.message || 'Archivo subido exitosamente.', 'success');
            document.getElementById('upload-individual-form').reset();
            await loadWorkerFilesTable(); // Recargar la tabla
        }
    } catch (error) {
        console.error("Error subiendo archivo individual:", error);
        showAlert('Error de conexión: ' + error.message, 'danger');
    } finally {
        submitButton.disabled = false;
        submitButton.innerHTML = '<i class="bi bi-upload"></i> Subir Archivo';
    }
}

async function loadCurrentManual() {
  try {
    // Cargar manual activo desde el backend
    const result = await DelipayrollAPI.getActiveManual();

    if (result.success && result.data) {
      const activeManual = result.data;
      const currentManualDiv = document.getElementById("current-manual");

      currentManualDiv.innerHTML = `
                <h6 class="text-primary">${activeManual.title}</h6>
                <p class="text-muted mb-2">${activeManual.description || "Sin descripción"}</p>
                <p><strong>Archivo:</strong> ${activeManual.fileName}</p>
                <p><strong>Tamaño:</strong> ${formatFileSize(activeManual.fileSize)}</p>
                <p><strong>Fecha:</strong> ${formatDate(activeManual.uploadedAt)}</p>
                <div class="mt-3">
                    <button class="btn btn-primary btn-sm" onclick="downloadManual('${activeManual.id}')">
                        <i class="bi bi-download"></i> Descargar
                    </button>
                </div>
            `;
    } else {
      const currentManualDiv = document.getElementById("current-manual");
      currentManualDiv.innerHTML =
        '<p class="text-muted">No hay manual cargado</p>';
    }
  } catch (error) {
    console.error("Error loading current manual:", error);
    const currentManualDiv = document.getElementById("current-manual");
    currentManualDiv.innerHTML =
      '<p class="text-muted">Error al cargar manual</p>';
  }
}

async function loadManualsTable() {
  try {
    // Cargar manuales desde el backend
    const result = await DelipayrollAPI.getManuals();

    if (result.success) {
      manuals = result.data;
    }
  } catch (error) {
    console.error("Error loading manuals from backend:", error);
  }

  const tbody = document.getElementById("manuals-tbody");

  if (manuals.length === 0) {
    tbody.innerHTML =
      '<tr><td colspan="5" class="text-center text-muted">No hay manuales cargados</td></tr>';
    return;
  }

  // Sort manuals by date (newest first)
  const sortedManuals = [...manuals].sort(
    (a, b) => new Date(b.uploadedAt) - new Date(a.uploadedAt),
  );

  tbody.innerHTML = sortedManuals
    .map(
      (manual) => `
        <tr>
            <td>${manual.title}</td>
            <td>${manual.description || "Sin descripción"}</td>
            <td>${formatDate(manual.uploadedAt)}</td>
            <td>
                <span class="badge ${manual.isActive ? "status-active" : "bg-secondary"}">
                    ${manual.isActive ? "Activo" : "Inactivo"}
                </span>
            </td>
            <td>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary" onclick="downloadManual('${manual.id}')" title="Descargar">
                        <i class="bi bi-download"></i>
                    </button>
                    ${!manual.isActive
          ? `
                        <button class="btn btn-outline-success" onclick="activateManual('${manual.id}')" title="Activar">
                            <i class="bi bi-check-circle"></i>
                        </button>
                    `
          : ""
        }
                    <button class="btn btn-outline-danger" onclick="deleteManual('${manual.id}')" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `,
    )
    .join("");
}

async function activateManual(manualId) {
  try {
    const result = await DelipayrollAPI.activateManual(manualId);

    if (result.success) {
      await loadManualsTable();
      await loadCurrentManual();
      showAlert("Manual activado exitosamente", "success");
    } else {
      showAlert("Error al activar manual: " + result.message, "danger");
    }
  } catch (error) {
    console.error("Error activating manual:", error);
    showAlert("Error de conexión con el servidor", "danger");
  }
}

async function deleteManual(manualId) {
  if (confirm("¿Está seguro de que desea eliminar este manual?")) {
    try {
      const result = await DelipayrollAPI.deleteManual(manualId);

      if (result.success) {
        await loadManualsTable();
        await loadCurrentManual();
        showAlert("Manual eliminado exitosamente", "success");
      } else {
        showAlert("Error al eliminar manual: " + result.message, "danger");
      }
    } catch (error) {
      console.error("Error deleting manual:", error);
      showAlert("Error de conexión con el servidor", "danger");
    }
  }
}

function downloadManual(manualId) {
  console.log("DownloadManual called:", manualId);

  const manual = manuals.find((m) => m.id === manualId);
  if (!manual) {
    showAlert("Manual no encontrado", "danger");
    console.error("Manual not found:", manualId);
    return;
  }

  console.log("Manual found for download:", manual);
  console.log("Manual fileName:", manual.fileName);

  try {
    // Usar acceso directo a archivos en lugar del endpoint API
    let downloadUrl;
    if (manual.fileName) {
      // Usar el nombre real del archivo
      downloadUrl = DelipayrollAPI.getManualDirectUrl(manual.fileName);
      console.log("Using direct file URL with fileName:", manual.fileName);
    } else {
      // Fallback: construir URL directa usando ID
      const baseUrl =
        "https://delitrack-delipayroll.jbb2s5.easypanel.host/backend";
      downloadUrl = `${baseUrl}/uploads/manuals/${manualId}.pdf`;
      console.log("Using fallback direct URL format");
    }

    console.log("Download URL:", downloadUrl);

    // Create download link
    const link = document.createElement("a");
    link.href = downloadUrl;
    link.download = manual.fileName || `${manualId}.pdf`;
    link.target = "_blank";

    // Trigger download
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    showAlert(`Descargando ${manual.fileName || manual.title}...`, "success");
  } catch (error) {
    console.error("Error downloading manual:", error);
    showAlert("Error al descargar el manual", "danger");
  }
}

// PDF Viewing and Download Functions
function viewPDF(documentId, type) {
  console.log("ViewPDF called:", documentId, type);

  const doc = documents.find((d) => d.id === documentId);
  if (!doc || !doc[type]) {
    showAlert("Documento no encontrado", "danger");
    console.error("Document not found:", documentId, type);
    return;
  }

  console.log("Document found:", doc);
  console.log("Document type data:", doc[type]);

  try {
    // Siempre usar acceso directo a archivos en lugar del endpoint API
    let pdfUrl;
    if (doc[type].fileName) {
      // Usar el nombre real del archivo
      pdfUrl = DelipayrollAPI.getDocumentDirectUrl(doc[type].fileName);
      console.log("Using direct file URL with fileName:", doc[type].fileName);
    } else {
      // Fallback: construir URL directa usando ID y tipo
      const baseUrl =
        "https://delitrack-delipayroll.jbb2s5.easypanel.host/backend";
      pdfUrl = `${baseUrl}/uploads/documents/${documentId}_${type}.pdf`;
      console.log("Using fallback direct URL format");
    }

    console.log("PDF URL:", pdfUrl);

    // Probar primero si el archivo existe intentando abrir en nueva pestaña
    const testWindow = window.open(pdfUrl, "_blank");

    // Si se abre correctamente, mostrar el modal también
    // setTimeout(() => {
    //     if (testWindow && !testWindow.closed) {
    //         showPDFModal(doc, type, pdfUrl, documentId);
    //     }
    // }, 500);
  } catch (error) {
    console.error("Error opening PDF:", error);
    showAlert("Error al abrir el PDF", "danger");
  }
}

function showPDFModal(doc, type, pdfUrl, documentId) {
  // Create modal for PDF viewer
  const modalHtml = `
        <div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content bg-dark">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-file-pdf"></i> ${doc[type].fileName}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-0" style="position: relative;">
                        <div id="pdf-loading" class="d-flex justify-content-center align-items-center" style="min-height: 500px;">
                            <div class="text-center">
                                <div class="spinner-border text-primary mb-3" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                                <p>Cargando PDF...</p>
                            </div>
                        </div>
                        <iframe 
                            id="pdf-frame"
                            src="${pdfUrl}" 
                            style="width: 100%; height: 600px; border: none; display: none;"
                            onload="hidePDFLoading()"
                            onerror="showPDFDownloadOnly('${documentId}', '${type}')">
                        </iframe>
                        <div id="pdf-error" style="display: none;">
                            <div class="text-center p-5">
                                <i class="bi bi-exclamation-triangle text-warning fs-1 mb-3"></i>
                                <h5>No se pudo cargar el PDF</h5>
                                <p class="text-muted">El archivo se abrió en una nueva pestaña.</p>
                                <button type="button" class="btn btn-primary" onclick="downloadPDF('${documentId}', '${type}')">
                                    <i class="bi bi-download"></i> Descargar archivo
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-success" onclick="downloadPDF('${documentId}', '${type}')">
                            <i class="bi bi-download"></i> Descargar
                        </button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    `;

  // Remove existing modal if any
  const existingModal = document.getElementById("pdfViewerModal");
  if (existingModal) {
    existingModal.remove();
  }

  // Add modal to DOM
  document.body.insertAdjacentHTML("beforeend", modalHtml);

  // Show modal
  const modal = new bootstrap.Modal(document.getElementById("pdfViewerModal"));
  modal.show();

  // Clean up when modal is hidden
  document
    .getElementById("pdfViewerModal")
    .addEventListener("hidden.bs.modal", function () {
      this.remove();
    });
}

function hidePDFLoading() {
  const loading = document.getElementById("pdf-loading");
  const frame = document.getElementById("pdf-frame");
  if (loading) loading.style.display = "none";
  if (frame) frame.style.display = "block";
}

function showPDFDownloadOnly(documentId, type) {
  const loading = document.getElementById("pdf-loading");
  const frame = document.getElementById("pdf-frame");
  const error = document.getElementById("pdf-error");

  if (loading) loading.style.display = "none";
  if (frame) frame.style.display = "none";
  if (error) error.style.display = "block";
}

function downloadPDF(documentId, type) {
  console.log("DownloadPDF called:", documentId, type);

  const doc = documents.find((d) => d.id === documentId);
  if (!doc || !doc[type]) {
    showAlert("Documento no encontrado", "danger");
    console.error("Document not found:", documentId, type);
    return;
  }

  console.log("Document found for download:", doc);
  console.log("Document type data:", doc[type]);

  try {
    // Siempre usar acceso directo a archivos en lugar del endpoint API
    let downloadUrl;
    if (doc[type].fileName) {
      // Usar el nombre real del archivo
      downloadUrl = DelipayrollAPI.getDocumentDirectUrl(doc[type].fileName);
      console.log("Using direct file URL with fileName:", doc[type].fileName);
    } else {
      // Fallback: construir URL directa usando ID y tipo
      const baseUrl =
        "https://delitrack-delipayroll.jbb2s5.easypanel.host/backend";
      downloadUrl = `${baseUrl}/uploads/documents/${documentId}_${type}.pdf`;
      console.log("Using fallback direct URL format");
    }

    console.log("Download URL:", downloadUrl);

    // Create download link
    const link = document.createElement("a");
    link.href = downloadUrl;
    link.download = doc[type].fileName || `${documentId}_${type}.pdf`;
    link.target = "_blank";

    // Trigger download
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    showAlert(`Descargando ${doc[type].fileName}...`, "success");
  } catch (error) {
    console.error("Error downloading PDF:", error);
    showAlert("Error al descargar el PDF", "danger");
  }
}

async function generateTimecardReport(workerId, week) {
    const worker = workers.find(w => w.id === workerId);
    if (!worker) {
        showAlert("Trabajador no encontrado para generar el reporte.", "danger");
        return;
    }

    showAlert(`Generando reporte de horas para ${worker.name} - Semana ${formatWeekString(week)}...`, "info", "Generando Reporte");

    try {
        

        const url = DelipayrollAPI.getApiUrl(API_CONFIG.ENDPOINTS.GENERATE_TIMECARD_REPORT) + `?worker_id=${workerId}&week_year=${week}`;
        
        window.open(url, '_blank'); // Abre el PDF en una nueva pestaña

        showAlert("Reporte de horas generado y abierto en una nueva pestaña.", "success");

    } catch (error) {
        console.error("Error al generar el reporte de horas:", error);
        showAlert("Error al generar el reporte de horas. Por favor, inténtelo de nuevo.", "danger");
    }
}

// Utility Functions
function generateId() {
  return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

function formatDate(dateString) {
  if (!dateString) return "";
  return new Date(dateString).toLocaleDateString("es-ES");
}

function formatTimeAgo(dateString) {
  const now = new Date();
  const date = new Date(dateString);
  const diffMs = now - date;
  const diffMins = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMins < 1) return "Hace un momento";
  if (diffMins < 60) return `Hace ${diffMins} minutos`;
  if (diffHours < 24) return `Hace ${diffHours} horas`;
  if (diffDays < 7) return `Hace ${diffDays} días`;
  return formatDate(dateString);
}

function getCurrentWeekString() {
  const now = new Date();
  const year = now.getFullYear();
  const week = getWeekNumber(now);
  return `${year}-W${String(week).padStart(2, "0")}`;
}

function getWeekNumber(date) {
  const d = new Date(
    Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()),
  );
  const dayNum = d.getUTCDay() || 7;
  d.setUTCDate(d.getUTCDate() + 4 - dayNum);
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
  return Math.ceil(((d - yearStart) / 86400000 + 1) / 7);
}

function formatWeekString(weekString) {
  const [year, week] = weekString.split("-W");
  return `Semana ${week} de ${year}`;
}

function formatFileSize(bytes) {
  if (bytes === 0) return "0 Bytes";
  const k = 1024;
  const sizes = ["Bytes", "KB", "MB", "GB"];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + " " + sizes[i];
}

function showAlert(message, type = "info", title = null) {
  // Create alert element
  const alertDiv = document.createElement("div");
  alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
  alertDiv.style.cssText =
    "top: 20px; right: 20px; z-index: 9999; min-width: 300px;";

  const alertContent = title
    ? `<h6 class="alert-heading">${title}</h6>${message}`
    : message;

  alertDiv.innerHTML = `
        ${alertContent}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

  document.body.appendChild(alertDiv);

  // Auto remove after 5 seconds
  setTimeout(() => {
    if (alertDiv.parentNode) {
      alertDiv.remove();
    }
  }, 5000);
}

function showLoadingIndicator(containerId) {
  const container = document.getElementById(containerId);
  if (container) {
    const existing = container.querySelector(".loading-indicator");
    if (!existing) {
      const loadingDiv = document.createElement("div");
      loadingDiv.className = "loading-indicator text-center py-5";
      loadingDiv.innerHTML = `
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <div class="mt-2 text-muted">Cargando datos...</div>
            `;
      container.prepend(loadingDiv);
    }
  }
}

function hideLoadingIndicator(containerId) {
  const container = document.getElementById(containerId);
  if (container) {
    const indicator = container.querySelector(".loading-indicator");
    if (indicator) {
      indicator.remove();
    }
  }
}

// Handle responsive sidebar
window.addEventListener("resize", function () {
  const sidebar = document.getElementById("sidebar");
  const mainContent = document.querySelector(".main-content");

  if (window.innerWidth > 768) {
    sidebar.classList.remove("show");
  }
});

// Handle clicks outside sidebar on mobile
document.addEventListener("click", function (e) {
  const sidebar = document.getElementById("sidebar");
  const sidebarToggle = e.target.closest('[onclick="toggleSidebar()"]');

  if (
    window.innerWidth <= 768 &&
    sidebar.classList.contains("show") &&
    !sidebar.contains(e.target) &&
    !sidebarToggle
  ) {
    sidebar.classList.remove("show");
  }
});

// Initialize sample data for demonstration
function initializeSampleData() {
  if (workers.length === 0) {
    const sampleWorkers = [
      {
        id: "worker1",
        name: "Juan Carlos Pérez",
        address: "Calle 123 #45-67, Bogotá",
        phone: "310-555-0123",
        birthdate: "1985-03-15",
        position: "Desarrollador Senior",
        startDate: "2023-01-15",
        emergencyContact: "María Pérez - 320-555-0456",
        additionalInfo: "Experiencia en JavaScript y Python",
        status: "active",
        createdAt: "2024-01-15T10:00:00Z",
      },
      {
        id: "worker2",
        name: "Ana María González",
        address: "Carrera 78 #12-34, Medellín",
        phone: "315-555-0789",
        birthdate: "1990-08-22",
        position: "Diseñadora UX/UI",
        startDate: "2023-03-10",
        emergencyContact: "Carlos González - 301-555-0321",
        additionalInfo: "Especialista en diseño de interfaces móviles",
        status: "active",
        createdAt: "2024-03-10T14:30:00Z",
      },
    ];

    workers = sampleWorkers;
    if (!isBackendConnected) {
      saveToLocalStorage();
    }
  }
}

// Migrate localStorage data to backend
async function migrateLocalStorageToBackend() {
  try {
    const localWorkers = JSON.parse(
      localStorage.getItem("delipayroll_workers") || "[]",
    );

    for (const worker of localWorkers) {
      const workerData = {
        name: worker.name,
        address: worker.address,
        phone: worker.phone,
        birthdate: worker.birthdate,
        position: worker.position,
        startDate: worker.startDate,
        emergencyContact: worker.emergencyContact,
        additionalInfo: worker.additionalInfo,
        status: worker.status || "active",
      };

      await DelipayrollAPI.createWorker(workerData);
    }

    // Clear localStorage after successful migration
    localStorage.removeItem("delipayroll_workers");
    localStorage.removeItem("delipayroll_documents");
    localStorage.removeItem("delipayroll_manuals");

    showAlert("Datos migrados exitosamente al backend", "success");
    return true;
  } catch (error) {
    console.error("Error migrando datos:", error);
    showAlert("Error durante la migración de datos", "danger");
    return false;
  }
}

async function generateSummaryReport(workerId, week) {
    const worker = workers.find(w => w.id === workerId);
    if (!worker) {
        showAlert("Trabajador no encontrado para generar el reporte.", "danger");
        return;
    }

    showAlert(`Generando reporte de resumen para ${worker.name} - Semana ${formatWeekString(week)}...`, "info", "Generando Reporte");

    try {
        const url = DelipayrollAPI.getApiUrl(API_CONFIG.ENDPOINTS.GENERATE_SUMMARY_REPORT) + `?worker_id=${workerId}&week_year=${week}`;
        
        window.open(url, '_blank'); // Abre el PDF en una nueva pestaña

        showAlert("Reporte de resumen generado y abierto en una nueva pestaña.", "success");

    } catch (error) {
        console.error("Error al generar el reporte de resumen:", error);
        showAlert("Error al generar el reporte de resumen. Por favor, inténtelo de nuevo.", "danger");
    }
}

/**
 * Carga y renderiza la tabla de archivos individuales.
 */
async function loadWorkerFilesTable() {
  const tbody = document.getElementById("worker-files-tbody");
  if (!tbody) return; 

  tbody.innerHTML = '<tr><td colspan="6" class="text-center">Cargando...</td></tr>';

  // 1. Obtenemos la oficina actual de la sesión del navegador
  const currentOffice = sessionStorage.getItem("delipayroll_office");

  try {
    // 2. Pasamos la oficina a la llamada de la API
    const result = await DelipayrollAPI.getWorkerFiles(currentOffice);
    console.log("Worker files fetched from backend:", result);
    
    if (result.success) {
      workerFiles = result.data; // Los datos YA VIENEN FILTRADOS desde el backend

      // 3. El bloque de filtrado de JavaScript que teníamos aquí se elimina
      
      if (workerFiles.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No hay documentos cargados.</td></tr>';
        return;
      }

      // 4. Renderizamos las filas (el HTML de la tabla no cambia)
      tbody.innerHTML = workerFiles.map(file => `
        <tr>
          <td>${file.worker_name || 'N/A'}</td>
          <td>${file.office || 'N/A'}</td>
          <td>${file.document_type}</td>
          <td>
            <a href="${API_CONFIG.BASE_URL.replace('/api', '')}/${file.file_path}" target="_blank" title="Ver archivo">
              <i class="bi bi-file-earmark-text"></i> ${file.file_name}
            </a>
          </td>
          <td>${formatDate(file.uploaded_at)}</td>
          <td>
            <button 
              class="btn btn-outline-danger btn-sm" 
              onclick="deleteWorkerFile(${file.id})" 
              title="Eliminar">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>
      `).join('');

    } else {
      tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">Error: ${result.message}</td></tr>`;
    }
  } catch (error) {
    console.error("Error cargando worker files:", error);
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error de conexión al cargar archivos.</td></tr>';
  }
}

/**
 * Maneja la eliminación de un archivo individual.
 * @param {number} fileId 
 */
async function deleteWorkerFile(fileId) {
  if (!confirm('¿Está seguro de que desea eliminar este documento? Esta acción no se puede deshacer.')) {
    return;
  }

  try {
    const result = await DelipayrollAPI.deleteWorkerFile(fileId);
    if (result.success) {
      showAlert(result.message, 'success');
      await loadWorkerFilesTable(); // Recargar la tabla
    } else {
      showAlert(`Error: ${result.message}`, 'danger');
    }
  } catch (error) {
    console.error("Error al eliminar archivo:", error);
    showAlert('Error de conexión: ' + error.message, 'danger');
  }
}

// Call initialize sample data
// initializeSampleData(); // Uncomment this line to add sample data
