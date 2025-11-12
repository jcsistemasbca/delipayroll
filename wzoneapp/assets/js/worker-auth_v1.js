/**
 * Worker Authentication System
 * Handles worker login/logout and session management with password support
 */
const BACKEND_URL = 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/';
class WorkerAuth {
    constructor() {
        this.storageKey = 'delipayroll_worker_session';
        this.sessionDuration = 24 * 60 * 60 * 1000; // 24 hours
    }

    /**
     * Authenticate worker with ID and password
     * @param {string} workerId - Worker ID
     * @param {string} password - Worker password (optional for first login)
     * @returns {Promise<Object>} Authentication result
     */

    // Backend Configuration
    
    async login(workerId, password = null) {
        try {
            // Clean and validate worker ID
            const cleanId = workerId.trim().toUpperCase();
            
            if (!cleanId) {
                throw new Error('ID de empleado requerido');
            }

            // Handle empty password for first time login
            const cleanPassword = password && password.trim() ? password.trim() : null;

            // Call API to verify worker exists and check password status
            const response = await fetch('https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_auth.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'login',
                    worker_id: cleanId,
                    password: cleanPassword
                })
            });

            if (!response.ok) {
                throw new Error(`Error del servidor: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Check if password needs to be set
                if (!data.password_set) {
                    return {
                        success: true,
                        needsPasswordSetup: true,
                        worker: data.worker,
                        message: 'Debe establecer una contraseña'
                    };
                }

                // Store session
                const session = {
                    workerId: cleanId,
                    workerData: data.worker,
                    loginTime: Date.now(),
                    expiresAt: Date.now() + this.sessionDuration
                };

                localStorage.setItem(this.storageKey, JSON.stringify(session));
                
                return {
                    success: true,
                    needsPasswordSetup: false,
                    worker: data.worker,
                    message: 'Inicio de sesión exitoso'
                };
            } else {
                throw new Error(data.message || 'Error de autenticación');
            }

        } catch (error) {
            console.error('Login error:', error);
            throw error;
        }
    }

    /**
     * Set password for first-time worker login
     * @param {string} workerId - Worker ID
     * @param {string} password - New password
     * @returns {Promise<Object>} Password setup result
     */
    async setPassword(workerId, password) {
        try {
            const cleanId = workerId.trim().toUpperCase();
            
            if (!cleanId || !password) {
                throw new Error('ID de empleado y contraseña requeridos');
            }

            if (password.length < 6) {
                throw new Error('La contraseña debe tener al menos 6 caracteres');
            }

            const response = await fetch('https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_auth.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'set_password',
                    worker_id: cleanId,
                    password: password
                })
            });

            const data = await response.json();

            if (data.success) {
                // Store session after successful password setup
                const session = {
                    workerId: cleanId,
                    workerData: data.worker,
                    loginTime: Date.now(),
                    expiresAt: Date.now() + this.sessionDuration
                };

                localStorage.setItem(this.storageKey, JSON.stringify(session));
                
                return {
                    success: true,
                    worker: data.worker,
                    message: 'Contraseña establecida exitosamente'
                };
            } else {
                throw new Error(data.message || 'Error al establecer contraseña');
            }

        } catch (error) {
            console.error('Set password error:', error);
            throw error;
        }
    }

    /**
     * Check if worker is authenticated
     * @returns {boolean} Authentication status
     */
    isAuthenticated() {
        try {
            const session = this.getSession();
            if (!session) return false;

            // Check if session has expired
            if (Date.now() > session.expiresAt) {
                this.logout();
                return false;
            }

            return true;
        } catch (error) {
            console.error('Auth check error:', error);
            this.logout();
            return false;
        }
    }

    /**
     * Get current session data
     * @returns {Object|null} Session data
     */
    getSession() {
        try {
            const sessionData = localStorage.getItem(this.storageKey);
            console.log('Info Sesion: '+sessionData)
            return sessionData ? JSON.parse(sessionData) : null;
        } catch (error) {
            console.error('Session get error:', error);
            return null;
        }
    }

    /**
     * Get current worker data
     * @returns {Object|null} Worker data
     */
    getCurrentWorker() {
        const session = this.getSession();
        return session ? session.workerData : null;
    }

    /**
     * Get current worker ID
     * @returns {string|null} Worker ID
     */
    getCurrentWorkerId() {
        const session = this.getSession();
        return session ? session.workerId : null;
    }

    /**
     * Logout worker and clear session
     */
    logout() {
        try {
            // Clear session data
            localStorage.removeItem(this.storageKey);
            
            // Force redirect to login page
            window.location.reload();
        } catch (error) {
            console.error('Logout error:', error);
            // Fallback: force page reload
            window.location.reload();
        }
    }

    /**
     * Extend session expiration
     */
    extendSession() {
        try {
            const session = this.getSession();
            if (session) {
                session.expiresAt = Date.now() + this.sessionDuration;
                localStorage.setItem(this.storageKey, JSON.stringify(session));
            }
        } catch (error) {
            console.error('Session extend error:', error);
        }
    }

    /**
     * Get session remaining time in minutes
     * @returns {number} Remaining minutes
     */
    getSessionRemainingTime() {
        const session = this.getSession();
        if (!session) return 0;

        const remaining = session.expiresAt - Date.now();
        return Math.max(0, Math.floor(remaining / (60 * 1000)));
    }

    /**
     * Check if session is about to expire (less than 30 minutes)
     * @returns {boolean} Near expiration status
     */
    isSessionNearExpiry() {
        return this.getSessionRemainingTime() < 30;
    }

    /**
     * Show session warning if near expiry
     */
    checkSessionWarning() {
        if (this.isAuthenticated() && this.isSessionNearExpiry()) {
            const remaining = this.getSessionRemainingTime();
            console.warn(`Session expires in ${remaining} minutes`);
            
            // You could show a toast notification here
            if (remaining <= 5) {
                this.showExpiryWarning();
            }
        }
    }

    /**
     * Show session expiry warning
     */
    showExpiryWarning() {
        // Create and show warning modal or toast
        const warning = document.createElement('div');
        warning.className = 'alert alert-warning position-fixed top-0 start-50 translate-middle-x mt-3';
        warning.style.zIndex = '9999';
        warning.innerHTML = `
            <i class="bi bi-exclamation-triangle me-2"></i>
            Su sesión expirará pronto. Haga clic en cualquier lugar para extenderla.
            <button type="button" class="btn-close ms-2" aria-label="Close"></button>
        `;

        document.body.appendChild(warning);

        // Auto remove after 10 seconds
        setTimeout(() => {
            if (warning.parentNode) {
                warning.remove();
            }
        }, 10000);

        // Close button handler
        warning.querySelector('.btn-close').addEventListener('click', () => {
            warning.remove();
        });

        // Extend session on any click
        const extendHandler = () => {
            this.extendSession();
            warning.remove();
            document.removeEventListener('click', extendHandler);
        };
        
        document.addEventListener('click', extendHandler);
    }
}

// Global instance
window.workerAuth = new WorkerAuth();
