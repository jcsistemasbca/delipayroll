/**
 * Worker Portal Application
 * Main application logic for worker portal
 */
class WorkerApp {
    constructor() {
        this.auth = new WorkerAuth();
        this.api = window.workerAPI || new WorkerAPI();
        this.currentWorker = null;
        this.currentWorkerId = null;
        this.refreshInterval = null;
        this.sessionCheckInterval = null;
        
        this.init();
    }

    /**
     * Initialize the application
     */
    init() {
        console.log('Initializing Worker Portal...');
        
        // DOM ready check
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.onDOMReady());
        } else {
            this.onDOMReady();
        }
    }

    /**
     * Handle DOM ready event
     */
    onDOMReady() {
        this.setupEventListeners();
        this.checkAuthentication();
        this.startSessionMonitoring();
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Login form
        const loginForm = document.getElementById('workerLoginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }

        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        if (togglePassword) {
            togglePassword.addEventListener('click', () => this.togglePasswordVisibility('workerPassword', togglePassword));
        }

        // Set password modal events
        this.setupPasswordModalEvents();

        // Logout button
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', () => this.handleLogout());
        }

        // PDF modal events
        this.setupPDFModalEvents();

        // Session tracking
        this.setupSessionTracking();

        // Window events
        window.addEventListener('beforeunload', () => this.cleanup());
        window.addEventListener('focus', () => this.handleWindowFocus());
    }

    /**
     * Handle window focus event
     */
    handleWindowFocus() {
        if (this.auth && this.auth.isAuthenticated()) {
            // Refresh session and check for updates
            this.auth.extendSession();
            
            // Optionally refresh dashboard data
            if (this.currentWorker) {
                this.loadDashboard();
            }
        }
    }

    /**
     * Cleanup before page unload
     */
    cleanup() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
        
        // Clear any pending timeouts or intervals
        if (this.sessionCheckInterval) {
            clearInterval(this.sessionCheckInterval);
        }
    }

    /**
     * Setup password modal event listeners
     */
    setupPasswordModalEvents() {
        // Toggle password visibility in modal
        const toggleNewPassword = document.getElementById('toggleNewPassword');
        if (toggleNewPassword) {
            toggleNewPassword.addEventListener('click', () => 
                this.togglePasswordVisibility('newPassword', toggleNewPassword));
        }

        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        if (toggleConfirmPassword) {
            toggleConfirmPassword.addEventListener('click', () => 
                this.togglePasswordVisibility('confirmPassword', toggleConfirmPassword));
        }

        // Password strength checking
        const newPasswordInput = document.getElementById('newPassword');
        const confirmPasswordInput = document.getElementById('confirmPassword');
        
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', () => this.checkPasswordStrength());
        }
        
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', () => this.validatePasswordMatch());
        }

        // Save password button
        const savePasswordBtn = document.getElementById('savePasswordBtn');
        if (savePasswordBtn) {
            savePasswordBtn.addEventListener('click', () => this.handleSetPassword());
        }
    }

    /**
     * Toggle password visibility
     */
    togglePasswordVisibility(inputId, toggleBtn) {
        const input = document.getElementById(inputId);
        const icon = toggleBtn.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    }

    /**
     * Check password strength
     */
    checkPasswordStrength() {
        const password = document.getElementById('newPassword').value;
        const strengthBar = document.getElementById('passwordStrengthBar');
        const strengthText = document.getElementById('passwordStrengthText');
        
        let strength = 0;
        let message = '';
        
        if (password.length >= 6) strength += 20;
        if (password.length >= 8) strength += 10;
        if (/[a-z]/.test(password)) strength += 15;
        if (/[A-Z]/.test(password)) strength += 15;
        if (/[0-9]/.test(password)) strength += 20;
        if (/[^A-Za-z0-9]/.test(password)) strength += 20;
        
        if (strength < 30) {
            message = 'Muy débil';
            strengthBar.className = 'progress-bar bg-danger';
        } else if (strength < 60) {
            message = 'Débil';
            strengthBar.className = 'progress-bar bg-warning';
        } else if (strength < 90) {
            message = 'Buena';
            strengthBar.className = 'progress-bar bg-info';
        } else {
            message = 'Muy fuerte';
            strengthBar.className = 'progress-bar bg-success';
        }
        
        strengthBar.style.width = strength + '%';
        strengthText.textContent = message;
        
        this.validatePasswordMatch();
    }

    /**
     * Validate password match
     */
    validatePasswordMatch() {
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const mismatchAlert = document.getElementById('passwordMismatch');
        const saveBtn = document.getElementById('savePasswordBtn');
        
        const isValid = newPassword.length >= 6 && newPassword === confirmPassword;
        
        if (confirmPassword.length > 0 && newPassword !== confirmPassword) {
            mismatchAlert.classList.remove('d-none');
        } else {
            mismatchAlert.classList.add('d-none');
        }
        
        saveBtn.disabled = !isValid;
    }

    /**
     * Setup PDF modal event listeners
     */
    setupPDFModalEvents() {
        // PDF modal events
        const pdfModal = document.getElementById('pdfModal');
        if (pdfModal) {
            pdfModal.addEventListener('hidden.bs.modal', () => this.clearPdfViewer());
        }

        // Download PDF button
        const downloadBtn = document.getElementById('downloadPdfBtn');
        if (downloadBtn) {
            downloadBtn.addEventListener('click', () => this.downloadCurrentPdf());
        }
    }

    /**
     * Clear PDF viewer
     */
    clearPdfViewer() {
        const pdfViewer = document.getElementById('pdfViewer');
        if (pdfViewer) {
            pdfViewer.src = '';
        }
    }

    /**
     * Refresh dashboard data
     */
    refreshDashboard() {
        if (this.currentWorker) {
            this.loadDashboard();
        }
    }

    /**
     * Setup session activity tracking
     */
    setupSessionTracking() {
        // Extend session on activity
        document.addEventListener('click', () => {
            if (this.auth.isAuthenticated()) {
                this.auth.extendSession();
            }
        });
    }

    /**
     * Check authentication status
     */
    checkAuthentication() {
        if (this.auth.isAuthenticated()) {
            this.currentWorker = this.auth.getCurrentWorker();
            this.showDashboard();
        } else {
            this.showLogin();
        }
    }

    /**
     * Start session monitoring
     */
    startSessionMonitoring() {
        // Check session every minute
        this.sessionCheckInterval = setInterval(() => {
            if (this.auth.isAuthenticated()) {
                this.auth.checkSessionWarning();
            }
        }, 60000);
    }

    /**
     * Handle login form submission
     */
    async handleLogin(event) {
        event.preventDefault();
        
        const workerId = document.getElementById('workerId').value.trim();
        const password = document.getElementById('workerPassword').value;
        const errorDiv = document.getElementById('loginError');
        const errorMessage = document.getElementById('errorMessage');
        const submitBtn = event.target.querySelector('button[type="submit"]');
        
        // Hide previous errors
        errorDiv.classList.add('d-none');
        
        // Validate inputs
        if (!workerId) {
            errorMessage.textContent = 'ID de empleado requerido';
            errorDiv.classList.remove('d-none');
            return;
        }
        
        // Show loading state
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Verificando...';
        
        try {
            const result = await this.auth.login(workerId, password);
            
            if (result.success) {
                if (result.needsPasswordSetup) {
                    // Show password setup modal
                    if(result.worker.type_contract !== 'Empleado'){
                        errorMessage.textContent = 'Los contratistas no pueden ingresar por este portal.';
                        errorDiv.classList.remove('d-none');
                        return;
                    }
                    this.currentWorkerId = workerId;
                    console.log('Resultador de login primer inicio:', result.worker);
                    this.showSetPasswordModal(result.worker);
                } else {
                    // Normal login - show dashboard
                    console.log('Resultador de login normal:', result.worker);
                    if(result.worker.type_contract !== 'Empleado'){
                        errorMessage.textContent = 'Los contratistas no pueden ingresar por este portal.';
                        errorDiv.classList.remove('d-none');
                        return;
                    }
                    this.currentWorker = result.worker;
                    this.showDashboard();
                }
            } else {
                errorMessage.textContent = result.message;
                errorDiv.classList.remove('d-none');
            }
        } catch (error) {
            console.error('Login error:', error);
            errorMessage.textContent = error.message || 'Error de conexión. Intente nuevamente.';
            errorDiv.classList.remove('d-none');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }

    /**
     * Show set password modal
     */
    showSetPasswordModal(worker) {
        const modal = new bootstrap.Modal(document.getElementById('setPasswordModal'));
        
        // Reset form
        document.getElementById('newPassword').value = '';
        document.getElementById('confirmPassword').value = '';
        document.getElementById('passwordMismatch').classList.add('d-none');
        document.getElementById('savePasswordBtn').disabled = true;
        
        // Reset password strength indicator
        const strengthBar = document.getElementById('passwordStrengthBar');
        const strengthText = document.getElementById('passwordStrengthText');
        strengthBar.style.width = '0%';
        strengthBar.className = 'progress-bar';
        strengthText.textContent = 'Ingrese una contraseña';
        
        modal.show();
    }

    

    /**
     * Handle set password
     */
    async handleSetPassword() {
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const saveBtn = document.getElementById('savePasswordBtn');
        
        if (newPassword !== confirmPassword) {
            alert('Las contraseñas no coinciden');
            return;
        }
        
        if (newPassword.length < 6) {
            alert('La contraseña debe tener al menos 6 caracteres');
            return;
        }
        
        // Show loading state
        const originalText = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Guardando...';
        
        try {
            const result = await this.auth.setPassword(this.currentWorkerId, newPassword);
            
            if (result.success) {
                // Hide modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('setPasswordModal'));
                modal.hide();
                
                // Set current worker and show dashboard
                this.currentWorker = result.worker;
                this.showDashboard();
                
                // Show success message
                this.showAlert('Contraseña establecida correctamente', 'success');
            } else {
                this.showAlert(result.message, 'danger');
            }
        } catch (error) {
            console.error('Set password error:', error);
            this.showAlert(error.message || 'Error al establecer contraseña', 'danger');
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    }

    /**
     * Show alert message
     */
    showAlert(message, type = 'info') {
        // Create alert element
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        alertDiv.innerHTML = `
            ${message}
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

    /**
     * Handle logout
     */
    async handleLogout(event) {
        if (event) {
            event.preventDefault();
        }
        
        try {
            const workerId = this.auth.getCurrentWorkerId();
            if (workerId) {
                await this.api.logWorkerActivity(workerId, 'logout', 'Cierre de sesión del portal');
            }
        } catch (error) {
            console.log('Error logging activity:', error);
        }
        
        // Clear session and redirect
        this.auth.logout();
    }

    /**
     * Show login container
     */
    showLogin() {
        const loginContainer = document.getElementById('loginContainer');
        const dashboardContainer = document.getElementById('dashboardContainer');
        
        if (loginContainer) loginContainer.classList.remove('d-none');
        if (dashboardContainer) dashboardContainer.classList.add('d-none');
        
        // Clear form
        const workerIdInput = document.getElementById('workerId');
        if (workerIdInput) workerIdInput.value = '';
        
        // Clear refresh interval
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    /**
     * Show dashboard container
     */
    showDashboard() {
        const loginContainer = document.getElementById('loginContainer');
        const dashboardContainer = document.getElementById('dashboardContainer');
        
        if (loginContainer) loginContainer.classList.add('d-none');
        if (dashboardContainer) dashboardContainer.classList.remove('d-none');
        
        this.loadDashboard();
        this.startAutoRefresh();




    }

    /**
     * Load dashboard data
     */
    async loadDashboard() {
        const workerId = this.auth.getCurrentWorkerId();
        if (!workerId) {
            this.showLogin();
            return;
        }

        try {
            // Update user display
            this.updateUserDisplay();
            
            // Load worker information
            await this.loadWorkerInfo();
            
            // Load worker documents
            await this.loadWorkerDocuments();
            
            // Load worker personal files
            await this.loadWorkerPersonalFiles();
            
            // Load available manuals
            await this.loadWorkerManuals();
            
            // Update last access
            await this.api.updateLastAccess(workerId);
            
        } catch (error) {
            console.error('Dashboard load error:', error);
            this.showError('Error al cargar el dashboard');
        }
    }

    /**
     * Update user display in navbar
     */
    updateUserDisplay() {
        const workerNameEl = document.getElementById('workerName');
        const workerIdDisplayEl = document.getElementById('workerIdDisplay');
        
        if (this.currentWorker) {
            if (workerNameEl) {
                workerNameEl.textContent = this.currentWorker.nombre || 'Trabajador';
            }
            if (workerIdDisplayEl) {
                workerIdDisplayEl.textContent = this.currentWorker.id || 'N/A';
            }
        }
    }

    /**
     * Load worker information
     */
    async loadWorkerInfo() {
        const infoContainer = document.getElementById('workerInfo');
        if (!infoContainer) return;

        try {
            const workerId = this.auth.getCurrentWorkerId();
            const workerData = await this.api.getWorkerInfo(workerId);

            
            
            console.log('Worker data:', workerData);

            if(workerData.type_contract == 'Contratista'){
                 // Clear session data
                localStorage.removeItem('delipayroll_worker_session');
                
                // Force redirect to login page
                window.location.reload();
            }


            if(workerData.terms_accepted == false){
                //muestra un modal para que acepte los terminos
                this.showTermsModal();
            }


            
            infoContainer.innerHTML = this.renderWorkerInfo(workerData);
        } catch (error) {
            console.error('Load worker info error:', error);
            infoContainer.innerHTML = this.renderError('Error al cargar información personal');
        }
    }

    /**
     * Render worker information
     */
    renderWorkerInfo(worker) {
        if (!worker) {
            return this.renderEmpty('No hay información disponible', 'person-x');
        }

        return `
            <div class="worker-info fade-in">
                <div class="worker-info-item">
                    <div class="worker-info-label">
                        <i class="bi bi-person me-2"></i>Nombre Completo
                    </div>
                    <div class="worker-info-value">${worker.nombre || 'N/A'}</div>
                </div>
                <div class="worker-info-item">
                    <div class="worker-info-label">
                        <i class="bi bi-card-text me-2"></i>ID de Empleado
                    </div>
                    <div class="worker-info-value">${worker.id || 'N/A'}</div>
                </div>
                <div class="worker-info-item">
                    <div class="worker-info-label">
                        <i class="bi bi-telephone me-2"></i>Teléfono
                    </div>
                    <div class="worker-info-value">${worker.telefono || 'N/A'}</div>
                </div>
                <div class="worker-info-item">
                    <div class="worker-info-label">
                        <i class="bi bi-briefcase me-2"></i>Cargo
                    </div>
                    <div class="worker-info-value">${worker.cargo || 'N/A'}</div>
                </div>
                <div class="worker-info-item">
                    <div class="worker-info-label">
                        <i class="bi bi-calendar-check me-2"></i>Fecha de Ingreso
                    </div>
                    <div class="worker-info-value">${this.api.formatDate(worker.fecha_ingreso) || 'N/A'}</div>
                </div>
                <div class="worker-info-item">
                    <div class="worker-info-label">
                        <i class="bi bi-circle-fill me-2 ${worker.estado === 'Activo' ? 'text-success' : 'text-danger'}"></i>Estado
                    </div>
                    <div class="worker-info-value">
                        <span class="status-badge ${worker.estado === 'Activo' ? 'status-active' : 'status-inactive'}">
                            ${worker.estado || 'N/A'}
                        </span>
                    </div>
                </div>
                <div class="worker-info-item">
                    
                    <div class="worker-info-value">
                        ${worker.contract_signed === false ? '<a href="/wzoneapp/firmar_contrato.html?worker_id=' + worker.id + '" class="btn btn-primary" target="_blank">Firmar Manual Empleado</a>' : '<a href="../contrato.html?worker_id=' + worker.id + '" class="btn btn-primary" target="_blank">Ver Manual Empleado</a>'}
                    </div>

                    <div class="worker-info-value mt-3">
                        ${worker.progseg_signed === false ? '<a href="/wzoneapp/firmar_prog_prev_acc.html?worker_id=' + worker.id + '" class="btn btn-primary" target="_blank">Firmar Programa de Seguridad</a>' : '<a href="../prog_prev_acc.html?worker_id=' + worker.id + '" class="btn btn-primary" target="_blank">Ver Programa de Seguridad</a>'}
                    </div>
                </div>
            </div>
        `;
    }

    

    /**
     * Load worker documents
     */
    async loadWorkerDocuments() {
        const documentsContainer = document.getElementById('workerDocuments');
        if (!documentsContainer) return;

        try {
            const workerId = this.auth.getCurrentWorkerId();
            console.log('Loading documents for worker:', workerId);
            
            const doc = await this.api.getWorkerDocuments(workerId);
            const documents = doc.documents;
            const repHorasSem = doc.total_sem_horas;
            console.log('Received documents:', documents);
            console.log('Total rep horas semana:', repHorasSem);
            
            documentsContainer.innerHTML = this.renderWorkerDocuments(documents, repHorasSem, workerId);
        } catch (error) {
            console.error('Load worker documents error:', error);
            documentsContainer.innerHTML = this.renderError('Error al cargar documentos: ' + error.message);
        }
    }

    /**
     * Load worker personal files from worker_files table
     */
    async loadWorkerPersonalFiles() {
        const filesContainer = document.getElementById('workerUploadedFiles');
        if (!filesContainer) return;

        try {
            const workerId = this.auth.getCurrentWorkerId();
            console.log('Loading personal files for worker:', workerId);
            
            const files = await this.api.getWorkerPersonalFiles(workerId);
            console.log('Received personal files:', files);
            
            filesContainer.innerHTML = this.renderWorkerPersonalFiles(files);
        } catch (error) {
            console.error('Load worker personal files error:', error);
            filesContainer.innerHTML = this.renderError('Error al cargar archivos personales: ' + error.message);
        }
    }

    /**
     * Load worker manuals
     */
    async loadWorkerManuals() {
        const manualsContainer = document.getElementById('workerManuals');
        if (!manualsContainer) return;

        try {
            console.log('Loading manuals...');
            
            const manuals = await this.api.getManuals();
            console.log('Received manuals:', manuals);
            
            manualsContainer.innerHTML = this.renderWorkerManuals(manuals);
        } catch (error) {
            console.error('Load worker manuals error:', error);
            manualsContainer.innerHTML = this.renderError('Error al cargar manuales: ' + error.message);
        }
    }

    /**
     * Render worker documents in table format like admin panel (responsive)
     */
    renderWorkerDocuments(documents, repHorasSem, workerId) {
        if (repHorasSem.length === 0) {
            return this.renderEmpty('No hay documentos disponibles', 'file-earmark-x');
        }

        //recorro repHorasSem
        var html = '';
        for(var i=0; i<repHorasSem.length; i++){
            var semana = repHorasSem[i].week_year;
            html += `<tr>
                    <td class="fw-semibold">${this.formatWeekYear(semana)}</td>
                    <td class="text-center">
                        
                            <a href="https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/generate_timecard_report.php?worker_id=${workerId}&week_year=${semana}" class="btn btn-outline-info btn-sm" target="_blank" title="Generar Tarjeta de Horas Semanal">
                                    <i class="bi bi-eye"></i> 
                                </a>
                    </td>
                    <td class="text-center">
                        <a href="https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/generar_summary_rep_user.html?worker_id=${workerId}&week_year=${semana}" class="btn btn-outline-info btn-sm" target="_blank" title="Generar Reporte de Resumen Semanal">
                                    <i class="bi bi-file-earmark-text"></i> 
                                </a>
                    </td>
                    <td class="text-center">
                    </td>
                </tr>`;
        }

        // NUEVO: Bucle para las tarjetas de MÓVIL
        var mobileCardsHtml = '';
        for(var i=0; i<repHorasSem.length; i++){
            var semana = repHorasSem[i].week_year;
            var timecardUrl = `https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/generate_timecard_report.php?worker_id=${workerId}&week_year=${semana}`;
            var summaryUrl = `https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/generar_summary_rep_user.html?worker_id=${workerId}&week_year=${semana}`;

            mobileCardsHtml += `
            <div class="mobile-document-card mb-3">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0 fw-bold">${this.formatWeekYear(semana)}</h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2">
                            <div class="col-6">
                                <small class="text-muted d-block mb-1">Tarjeta Horas:</small>
                                <a href="${timecardUrl}" class="btn btn-primary btn-sm w-100" target="_blank" title="Ver Tarjeta de Horas">
                                    <i class="bi bi-eye me-2"></i> Ver
                                </a>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block mb-1">Resumen:</small>
                                <a href="${summaryUrl}" class="btn btn-primary btn-sm w-100" target="_blank" title="Ver Resumen">
                                    <i class="bi bi-file-earmark-text me-2"></i> Ver
                                </a>
                            </div>
                            <div class="col-12 mt-2">
                                <small class="text-muted d-block mb-1">Comprobante:</small>
                                <span class="text-muted small">No disponible</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
        }


        return `
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">SEMANA</th>
                            <th scope="col" class="text-center">TARJETA HORAS</th>
                            <th scope="col" class="text-center">RESUMEN</th>
                            <th scope="col" class="text-center">COMPROBANTE</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${html}
                    </tbody>
                </table>
            </div>
            <div class="mobile-documents-container d-md-none">
                ${mobileCardsHtml}
            </div>
            
        `;
    }

    

    /**
     * Format week year for display
     */
    formatWeekYear(weekYear) {
        if (!weekYear || weekYear === 'Sin fecha') {
            return 'Sin fecha';
        }
        
        // Convert formats like "2025-W01" to "Semana 01 de 2025"
        if (weekYear.match(/^\d{4}-W\d+$/)) {
            const parts = weekYear.split('-W');
            const year = parts[0];
            const week = parts[1].padStart(2, '0');
            return `Semana ${week} de ${year}`;
        }
        
        return weekYear;
    }

    /**
     * Render worker personal files
     */
    renderWorkerPersonalFiles(files) {
        if (!files || files.length === 0) {
            return this.renderEmpty('No hay archivos personales disponibles', 'file-earmark-x');
        }

        // Desktop table view
        const tableRows = files.map(file => {
            const fecha = file.fecha_formateada || 'N/A';
            
            return `
                <tr class="d-none d-md-table-row">
                    <td class="fw-semibold">${file.document_type || 'Documento'}</td>
                    <td class="text-muted small">${file.file_name || 'Sin nombre'}</td>
                    <td class="text-center small">${file.office || 'N/A'}</td>
                    <td class="text-center small">${fecha}</td>
                    <td class="text-center">
                        <div class="btn-group" role="group">
                            <button type="button" 
                                    class="btn btn-sm btn-outline-primary" 
                                    onclick="workerApp.viewPersonalFile(${file.id})" 
                                    title="Ver ${file.document_type}">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" 
                                    class="btn btn-sm btn-outline-success" 
                                    onclick="workerApp.downloadPersonalFile(${file.id})" 
                                    title="Descargar ${file.document_type}">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        // Mobile card layout
        const mobileCards = files.map(file => {
            const fecha = file.fecha_formateada || 'N/A';
            
            return `
                <div class="mobile-personal-file-card d-md-none mb-3">
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0 fw-bold">${file.document_type || 'Documento'}</h6>
                        </div>
                        <div class="card-body p-3">
                            <p class="text-muted small mb-2"><strong>Archivo:</strong> ${file.file_name || 'Sin nombre'}</p>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <small class="text-muted">Oficina:</small><br>
                                    <small class="fw-semibold">${file.office || 'N/A'}</small>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">Fecha:</small><br>
                                    <small class="fw-semibold">${fecha}</small>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" 
                                        class="btn btn-outline-primary btn-sm flex-fill" 
                                        onclick="workerApp.viewPersonalFile(${file.id})" 
                                        title="${file.document_type}">
                                    <i class="bi bi-eye me-2"></i>
                                    Ver
                                </button>
                                <button type="button" 
                                        class="btn btn-outline-success btn-sm flex-fill" 
                                        onclick="workerApp.downloadPersonalFile(${file.id})" 
                                        title="Descargar ${file.document_type}">
                                    <i class="bi bi-download me-2"></i>
                                    Descargar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        return `
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover mb-0">
                    <thead class="table-secondary">
                        <tr>
                            <th scope="col">TIPO DE DOCUMENTO</th>
                            <th scope="col">NOMBRE DEL ARCHIVO</th>
                            <th scope="col" class="text-center">OFICINA</th>
                            <th scope="col" class="text-center">FECHA</th>
                            <th scope="col" class="text-center">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRows}
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile Card View -->
            <div class="mobile-personal-files-container d-md-none">
                ${mobileCards}
            </div>
        `;
    }

    /**
     * Render worker manuals
     */
    renderWorkerManuals(manuals) {
        if (!manuals || manuals.length === 0) {
            return this.renderEmpty('No hay manuales disponibles', 'book');
        }

        // Desktop table view
        const tableRows = manuals.map(manual => {
            const fecha = this.api.formatDate(manual.fecha_subida) || 'N/A';
            const tamano = manual.tamano_archivo ? this.formatFileSize(manual.tamano_archivo) : 'N/A';
            
            return `
                <tr class="d-none d-md-table-row">
                    <td class="fw-semibold">${manual.titulo || 'Sin título'}</td>
                    <td class="text-muted small">${manual.descripcion || 'Sin descripción'}</td>
                    <td class="text-center small">${fecha}</td>
                    <td class="text-center small">${tamano}</td>
                    <td class="text-center">
                        <div class="btn-group" role="group">
                            <button type="button" 
                                    class="btn btn-sm btn-outline-primary" 
                                    onclick="workerApp.viewManual('${manual.id}')" 
                                    title="Ver ${manual.titulo}">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" 
                                    class="btn btn-sm btn-outline-success" 
                                    onclick="workerApp.downloadManual('${manual.id}')" 
                                    title="Descargar ${manual.titulo}">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        // Mobile card layout
        const mobileCards = manuals.map(manual => {
            const fecha = this.api.formatDate(manual.fecha_subida) || 'N/A';
            const tamano = manual.tamano_archivo ? this.formatFileSize(manual.tamano_archivo) : 'N/A';
            
            return `
                <div class="mobile-manual-card d-md-none mb-3">
                    <div class="card">
                        <div class="card-header bg-warning text-dark">
                            <h6 class="mb-0 fw-bold">${manual.titulo || 'Sin título'}</h6>
                        </div>
                        <div class="card-body p-3">
                            <p class="text-muted small mb-2">${manual.descripcion || 'Sin descripción'}</p>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <small class="text-muted">Fecha:</small><br>
                                    <small class="fw-semibold">${fecha}</small>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">Tamaño:</small><br>
                                    <small class="fw-semibold">${tamano}</small>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" 
                                        class="btn btn-outline-primary btn-sm flex-fill" 
                                        onclick="workerApp.viewManual('${manual.id}')" 
                                        title="${manual.titulo}">
                                    <i class="bi bi-eye me-2"></i>
                                    Ver
                                </button>
                                <button type="button" 
                                        class="btn btn-outline-success btn-sm flex-fill" 
                                        onclick="workerApp.downloadManual('${manual.id}')" 
                                        title="Descargar ${manual.titulo}">
                                    <i class="bi bi-download me-2"></i>
                                    Descargar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        return `
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover mb-0">
                    <thead class="table-warning">
                        <tr>
                            <th scope="col">TÍTULO</th>
                            <th scope="col">DESCRIPCIÓN</th>
                            <th scope="col" class="text-center">FECHA</th>
                            <th scope="col" class="text-center">TAMAÑO</th>
                            <th scope="col" class="text-center">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRows}
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile Card View -->
            <div class="mobile-manuals-container d-md-none">
                ${mobileCards}
            </div>
        `;
    }

    /**
     * Render individual document cell with buttons (Desktop)
     */
    renderDocumentCell(doc, defaultText) {
        if (!doc) {
            return `<span class="text-muted"><i class="bi bi-dash-lg"></i></span>`;
        }
        
        const fileName = doc.nombre_documento || 'Documento';
        
        return `
            <div class="btn-group" role="group">
                <button type="button" 
                        class="btn btn-sm btn-outline-primary" 
                        onclick="workerApp.viewDocument('${doc.id}')" 
                        title="Ver ${fileName}">
                    <i class="bi bi-eye"></i>
                </button>
                <button type="button" 
                        class="btn btn-sm btn-outline-success" 
                        onclick="workerApp.downloadDocument('${doc.id}')" 
                        title="Descargar ${fileName}">
                    <i class="bi bi-download"></i>
                </button>
            </div>
        `;
    }

    /**
     * Render document cell for mobile cards
     */
    renderMobileDocumentCell(doc) {
        if (!doc) {
            return `<span class="text-muted">No disponible</span>`;
        }
        
        const fileName = doc.nombre_documento || 'Documento';
        
        return `
            <div class="d-flex gap-2">
                <button type="button" 
                        class="btn btn-outline-primary btn-sm flex-fill" 
                        onclick="workerApp.viewDocument('${doc.id}')" 
                        title="${fileName}">
                    <i class="bi bi-eye me-2"></i>
                    Ver
                </button>
                <button type="button" 
                        class="btn btn-outline-success btn-sm flex-fill" 
                        onclick="workerApp.downloadDocument('${doc.id}')" 
                        title="Descargar ${fileName}">
                    <i class="bi bi-download me-2"></i>
                    Descargar
                </button>
            </div>
        `;
    }

    /**
     * Load recent activity
     */
    async loadRecentActivity() {
        const activityContainer = document.getElementById('recentActivity');
        if (!activityContainer) return;

        try {
            const workerId = this.auth.getCurrentWorkerId();
            const activities = await this.api.getWorkerActivity(workerId);
            
            activityContainer.innerHTML = this.renderRecentActivity(activities);
        } catch (error) {
            console.error('Load recent activity error:', error);
            activityContainer.innerHTML = this.renderError('Error al cargar actividad reciente');
        }
    }

    /**
     * Render recent activity
     */
    renderRecentActivity(activities) {
        if (!activities || activities.length === 0) {
            return this.renderEmpty('No hay actividad reciente', 'clock-history');
        }

        const activityHtml = activities.slice(0, 10).map(activity => `
            <div class="activity-item fade-in">
                <div class="activity-time">
                    <i class="bi bi-clock me-1"></i>
                    ${this.api.formatDate(activity.fecha)}
                </div>
                <div class="activity-description">
                    <i class="bi bi-${this.getActivityIcon(activity.tipo)} me-2"></i>
                    ${activity.descripcion}
                </div>
            </div>
        `).join('');

        return `<div class="activity-timeline">${activityHtml}</div>`;
    }

    /**
     * Get activity icon based on type
     */
    getActivityIcon(type) {
        const iconMap = {
            'login': 'box-arrow-in-right',
            'logout': 'box-arrow-right',
            'view_document': 'eye',
            'download_document': 'download',
            'update_info': 'pencil'
        };
        return iconMap[type] || 'activity';
    }

    /**
     * View document
     */
    async viewDocument(documentId) {
        try {
            const workerId = this.auth.getCurrentWorkerId();
            const documents = await this.api.getWorkerDocuments(workerId);
            const doc = documents.find(d => d.id == documentId);
            
            if (!doc) {
                this.showError('Documento no encontrado');
                return;
            }
            
            const fileName = doc.nombre_documento || doc.nombre_archivo;
            const url = this.api.getDocumentDirectUrl(fileName);
            const modal = new bootstrap.Modal(document.getElementById('pdfModal'));
            const pdfViewer = document.getElementById('pdfViewer');
            const pdfTitle = document.getElementById('pdfTitle');
            
            pdfTitle.textContent = fileName || 'Documento';
            pdfViewer.src = url;
            
            // Store current PDF info for download
            this.currentPdf = { 
                url, 
                filename: fileName,
                documentId: documentId,
                document: doc
            };
            
            modal.show();
            
            // Log activity
            await this.api.logWorkerActivity(workerId, 'view_document', `Visualizó documento: ${fileName}`);
            
        } catch (error) {
            console.error('View document error:', error);
            this.showError('Error al visualizar el documento: ' + error.message);
        }
    }

    /**
     * Download document
     */
    async downloadDocument(documentId) {
        try {
            const workerId = this.auth.getCurrentWorkerId();
            const documents = await this.api.getWorkerDocuments(workerId);
            const doc = documents.find(d => d.id == documentId);
            
            if (!doc) {
                this.showError('Documento no encontrado');
                return;
            }
            
            const fileName = doc.nombre_documento || doc.nombre_archivo;
            const url = this.api.getDocumentDirectUrl(fileName);
            
            // Create download link
            const link = document.createElement('a');
            link.href = url;
            link.download = fileName;
            link.target = '_blank';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Log activity
            await this.api.logWorkerActivity(workerId, 'download_document', `Descargó documento: ${fileName}`);
            
        } catch (error) {
            console.error('Download document error:', error);
            this.showError('Error al descargar el documento: ' + error.message);
        }
    }

    /**
     * Download current PDF from modal
     */
    async downloadCurrentPdf() {
        if (this.currentPdf && this.currentPdf.documentId) {
            await this.downloadDocument(this.currentPdf.documentId);
        } else if (this.currentPdf && this.currentPdf.manualId) {
            await this.downloadManual(this.currentPdf.manualId);
        } else if (this.currentPdf && this.currentPdf.personalFileId) {
            await this.downloadPersonalFile(this.currentPdf.personalFileId);
        } else if (this.currentPdf) {
            // Fallback to direct download
            const link = document.createElement('a');
            link.href = this.currentPdf.url;
            link.download = this.currentPdf.filename;
            link.target = '_blank';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }

    /**
     * View personal file
     */
    async viewPersonalFile(fileId) {
        try {
            const workerId = this.auth.getCurrentWorkerId();
            const files = await this.api.getWorkerPersonalFiles(workerId);
            const file = files.find(f => f.id == fileId);
            
            if (!file) {
                this.showError('Archivo no encontrado');
                return;
            }
            
            const fileName = file.file_name;
            const url = this.api.getPersonalFileDirectUrl(file.file_path);
            const modal = new bootstrap.Modal(document.getElementById('pdfModal'));
            const pdfViewer = document.getElementById('pdfViewer');
            const pdfTitle = document.getElementById('pdfTitle');
            
            pdfTitle.textContent = `${file.document_type} - ${fileName}`;
            pdfViewer.src = url;
            
            // Store current PDF info for download
            this.currentPdf = { 
                url, 
                filename: fileName,
                personalFileId: fileId,
                file: file
            };
            
            modal.show();
            
            // Log activity
            await this.api.logWorkerActivity(workerId, 'view_personal_file', `Visualizó archivo personal: ${fileName} (${file.document_type})`);
            
        } catch (error) {
            console.error('View personal file error:', error);
            this.showError('Error al visualizar el archivo: ' + error.message);
        }
    }

    /**
     * Download personal file
     */
    async downloadPersonalFile(fileId) {
        try {
            const workerId = this.auth.getCurrentWorkerId();
            const files = await this.api.getWorkerPersonalFiles(workerId);
            const file = files.find(f => f.id == fileId);
            
            if (!file) {
                this.showError('Archivo no encontrado');
                return;
            }
            
            const fileName = file.file_name;
            const url = this.api.getPersonalFileDirectUrl(file.file_path);
            
            // Create download link
            const link = document.createElement('a');
            link.href = url;
            link.download = fileName;
            link.target = '_blank';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Log activity
            await this.api.logWorkerActivity(workerId, 'download_personal_file', `Descargó archivo personal: ${fileName} (${file.document_type})`);
            
        } catch (error) {
            console.error('Download personal file error:', error);
            this.showError('Error al descargar el archivo: ' + error.message);
        }
    }

    /**
     * View manual
     */
    async viewManual(manualId) {
        try {
            const manuals = await this.api.getManuals();
            const manual = manuals.find(m => m.id == manualId);
            
            if (!manual) {
                this.showError('Manual no encontrado');
                return;
            }
            
            const fileName = manual.nombre_archivo;
            const url = this.api.getManualDirectUrl(fileName);
            const modal = new bootstrap.Modal(document.getElementById('pdfModal'));
            const pdfViewer = document.getElementById('pdfViewer');
            const pdfTitle = document.getElementById('pdfTitle');
            
            pdfTitle.textContent = manual.titulo || 'Manual';
            pdfViewer.src = url;
            
            // Store current PDF info for download
            this.currentPdf = { 
                url, 
                filename: fileName,
                manualId: manualId,
                manual: manual
            };
            
            modal.show();
            
            // Log activity
            const workerId = this.auth.getCurrentWorkerId();
            await this.api.logWorkerActivity(workerId, 'view_manual', `Visualizó manual: ${manual.titulo}`);
            
        } catch (error) {
            console.error('View manual error:', error);
            this.showError('Error al visualizar el manual: ' + error.message);
        }
    }

    /**
     * Download manual
     */
    async downloadManual(manualId) {
        try {
            const manuals = await this.api.getManuals();
            const manual = manuals.find(m => m.id == manualId);
            
            if (!manual) {
                this.showError('Manual no encontrado');
                return;
            }
            
            const fileName = manual.nombre_archivo;
            const url = this.api.getManualDirectUrl(fileName);
            
            // Create download link
            const link = document.createElement('a');
            link.href = url;
            link.download = fileName;
            link.target = '_blank';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Log activity
            const workerId = this.auth.getCurrentWorkerId();
            await this.api.logWorkerActivity(workerId, 'download_manual', `Descargó manual: ${manual.titulo}`);
            
        } catch (error) {
            console.error('Download manual error:', error);
            this.showError('Error al descargar el manual: ' + error.message);
        }
    }

    /**
     * Format file size for display
     */
    formatFileSize(bytes) {
        if (!bytes || bytes === 0) return '0 B';
        
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Clear PDF viewer
     */
    clearPdfViewer() {
        const pdfViewer = document.getElementById('pdfViewer');
        if (pdfViewer) {
            pdfViewer.src = '';
        }
        this.currentPdf = null;
    }

    /**
     * Refresh dashboard data
     */
    async refreshDashboard() {
        if (this.auth.isAuthenticated()) {
            await this.loadDashboard();
        }
    }

    /**
     * Start auto-refresh
     */
    startAutoRefresh() {
        // Refresh every 5 minutes
        this.refreshInterval = setInterval(() => {
            this.refreshDashboard();
        }, 300000);
    }

    /**
     * Render error message
     */
    renderError(message) {
        return `
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>
                ${message}
            </div>
        `;
    }

    /**
     * Render empty state
     */
    renderEmpty(message, icon = 'inbox') {
        return `
            <div class="empty-state">
                <i class="bi bi-${icon}"></i>
                <p>${message}</p>
            </div>
        `;
    }

    /**
     * Show error toast/alert
     */
    showError(message) {
        // Create error toast
        const toast = document.createElement('div');
        toast.className = 'toast align-items-center text-white bg-danger border-0 position-fixed top-0 end-0 m-3';
        toast.style.zIndex = '9999';
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;

        document.body.appendChild(toast);
        
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        // Remove after hidden
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });
    }

    /**
 * Show terms and conditions modal
 */
async showTermsModal() {
    // Create modal if it doesn't exist
    if (!document.getElementById('termsModal')) {
        const modalHtml = `
            <div class="modal fade" id="termsModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">
                                <i class="bi bi-file-text me-2"></i>
                                Términos y Condiciones
                            </h5>
                        </div>
                        <div class="modal-body">
                            <div class="terms-content mb-4">
                                <h6 class="fw-bold">1. Aceptación de Términos</h6>
                                <p>Al acceder y utilizar el portal del trabajador, usted acepta cumplir con estos términos y condiciones de uso. Si no está de acuerdo con alguna parte de estos términos, no podrá acceder al servicio.</p>
                                
                                <h6 class="fw-bold mt-4">2. Uso del Portal</h6>
                                <p>El portal es exclusivamente para uso personal y no comercial. Usted es responsable de mantener la confidencialidad de su cuenta y contraseña.</p>
                                
                                <h6 class="fw-bold mt-4">3. Privacidad y Seguridad</h6>
                                <p>Nos comprometemos a proteger su información personal de acuerdo con nuestra política de privacidad. Usted es responsable de mantener seguras sus credenciales de acceso.</p>
                                
                                <h6 class="fw-bold mt-4">4. Documentos Digitales</h6>
                                <p>Los documentos disponibles en el portal son para su uso personal. No está permitido compartir, distribuir o modificar estos documentos sin autorización.</p>
                                
                                <h6 class="fw-bold mt-4">5. Responsabilidades</h6>
                                <p>Usted se compromete a:</p>
                                <ul>
                                    <li>No compartir su cuenta con terceros</li>
                                    <li>Mantener su información personal actualizada</li>
                                    <li>Usar el portal de manera responsable</li>
                                    <li>Notificar cualquier uso no autorizado de su cuenta</li>
                                </ul>
                            </div>
                            
                            <div class="form-check user-select-none">
                                <input class="form-check-input" type="checkbox" id="acceptTerms">
                                <label class="form-check-label" for="acceptTerms">
                                    He leído y acepto los términos y condiciones
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" id="confirmTermsBtn" disabled>
                                <i class="bi bi-check-circle me-2"></i>
                                Aceptar y Continuar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Setup event listeners
        const acceptTermsCheckbox = document.getElementById('acceptTerms');
        const confirmTermsBtn = document.getElementById('confirmTermsBtn');
        
        acceptTermsCheckbox.addEventListener('change', (e) => {
            confirmTermsBtn.disabled = !e.target.checked;
        });
        
        confirmTermsBtn.addEventListener('click', async () => {
            try {
                const workerId = this.auth.getCurrentWorkerId();
                // Call API to update terms acceptance
                await this.api.acceptTerms(workerId);
                
                // Log activity
                await this.api.logWorkerActivity(
                    workerId, 
                    'accept_terms', 
                    'Aceptó los términos y condiciones'
                );
                
                // Hide modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('termsModal'));
                modal.hide();
                
                // Show success message
                this.showAlert('Términos y condiciones aceptados correctamente', 'success');
                
            } catch (error) {
                console.error('Error accepting terms:', error);
                this.showError('Error al aceptar los términos: ' + error.message);
            }
        });
    }
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('termsModal'));
    modal.show();
}
}

// Initialize app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Make sure classes are available
    if (typeof WorkerAuth === 'undefined') {
        console.error('WorkerAuth class not found');
        return;
    }
    
    if (typeof WorkerAPI === 'undefined') {
        console.error('WorkerAPI class not found');
        return;
    }
    
    // Initialize worker API first
    window.workerAPI = new WorkerAPI();
    
    // Initialize the app
    window.workerApp = new WorkerApp();
    window.app = window.workerApp; // Backward compatibility
    
    console.log('Worker Portal initialized successfully');
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/wzoneapp/sw.js')
    }
});


