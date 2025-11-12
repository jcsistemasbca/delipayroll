/**
 * Worker API System
 * Handles API calls for worker portal
 */
class WorkerAPI {
    constructor() {
        this.baseURL = '../backend/api';
        this.uploadsURL = '../backend/uploads';
    }

    /**
     * Get worker information by ID
     * @param {string} workerId - Worker ID
     * @returns {Promise<Object>} Worker data
     */
    async getWorkerInfo(workerId) {
        try {
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'get_worker_info',
                    worker_id: workerId
                })
            });

            const data = await response.json();
            
            if (data.success) {
                return data.worker;
            } else {
                throw new Error(data.message || 'Error al obtener información del trabajador');
            }
        } catch (error) {
            console.error('Get worker info error:', error);
            throw error;
        }
    }

    

    async acceptTerms(workerId) {
    try {
        const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: 'accept_terms',
                worker_id: workerId
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Error al aceptar los términos');
        }
        
        return data;
        
    } catch (error) {
        console.error('API Error:', error);
        throw new Error('Error de conexión al aceptar los términos');
    }
}

    /**
     * Get worker documents
     * @param {string} workerId - Worker ID
     * @returns {Promise<Array>} Array of documents
     */
    async getWorkerDocuments(workerId) {
        try {
            console.log('Getting worker documents for:', workerId);
            
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'get_worker_documents',
                    worker_id: workerId
                })
            });

            console.log('Response status:', response.status);
            const data = await response.json();
            console.log('Response data:', data);
            
            if (data.success) {
                return data || [];
            } else {
                throw new Error(data.message || 'Error al obtener documentos del trabajador');
            }
        } catch (error) {
            console.error('Get worker documents error:', error);
            throw error;
        }
    }

    /**
     * Get worker personal files from worker_files table
     * @param {string} workerId - Worker ID
     * @returns {Promise<Array>} Array of personal files
     */
    async getWorkerPersonalFiles(workerId) {
        try {
            console.log('Getting worker personal files for:', workerId);
            
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'get_worker_personal_files',
                    worker_id: workerId
                })
            });

            console.log('Response status:', response.status);
            const data = await response.json();
            console.log('Personal files response data:', data);
            
            if (data.success) {
                return data.files || [];
            } else {
                throw new Error(data.message || 'Error al obtener archivos personales');
            }
        } catch (error) {
            console.error('Get worker personal files error:', error);
            throw error;
        }
    }

    /**
     * Get worker activity log
     * @param {string} workerId - Worker ID
     * @returns {Promise<Array>} Array of activities
     */
    async getWorkerActivity(workerId) {
        try {
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'get_worker_activity',
                    worker_id: workerId
                })
            });

            const data = await response.json();
            
            if (data.success) {
                return data.activities || [];
            } else {
                throw new Error(data.message || 'Error al obtener actividad del trabajador');
            }
        } catch (error) {
            console.error('Get worker activity error:', error);
            throw error;
        }
    }

    /**
     * Get available manuals
     * @returns {Promise<Array>} Array of manuals
     */
    async getManuals() {
        try {
            console.log('Getting manuals...');
            
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'get_manuals'
                })
            });

            console.log('Manuals response status:', response.status);
            const data = await response.json();
            console.log('Manuals response data:', data);
            
            if (data.success) {
                return data.manuals || [];
            } else {
                throw new Error(data.message || 'Error al obtener manuales');
            }
        } catch (error) {
            console.error('Get manuals error:', error);
            throw error;
        }
    }

    /**
     * Get direct document URL for viewing/downloading
     * @param {string} filename - Document filename
     * @returns {string} Direct URL to document
     */
    getDocumentDirectUrl(filename) {
        if (!filename) {
            console.error('Filename is required for document URL');
            return '#';
        }

        // Use server URL for documents (desde el mismo servidor donde está la aplicación)
        const url = `${this.uploadsURL}/documents/${filename}`;
        console.log('Generated document URL:', url);
        return url;
    }

    /**
     * Get direct manual URL for viewing/downloading
     * @param {string} filename - Manual filename
     * @returns {string} Direct URL to manual
     */
    getManualDirectUrl(filename) {
        if (!filename) {
            console.error('Filename is required for manual URL');
            return '#';
        }

        // Use server URL for manuals
        const url = `${this.uploadsURL}/manuals/${filename}`;
        console.log('Generated manual URL:', url);
        return url;
    }

    /**
     * Get direct personal file URL for viewing/downloading
     * @param {string} filePath - File path from worker_files table
     * @returns {string} Direct URL to personal file
     */
    getPersonalFileDirectUrl(filePath) {
        if (!filePath) {
            console.error('File path is required for personal file URL');
            return '#';
        }

        // Use server URL for personal files
        // filePath already comes with the full path from the table
        const url = filePath.startsWith('http') 
            ? filePath 
            : `https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/${filePath}`;
        
        console.log('Generated personal file URL:', url);
        return url;
    }

    /**
     * Log worker activity
     * @param {string} workerId - Worker ID
     * @param {string} action - Action performed
     * @param {string} description - Action description
     * @returns {Promise<boolean>} Success status
     */
    async logWorkerActivity(workerId, action, description) {
        try {
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'log_activity',
                    worker_id: workerId,
                    activity_type: action,
                    description: description
                })
            });

            const data = await response.json();
            return data.success || false;
        } catch (error) {
            console.error('Log activity error:', error);
            return false;
        }
    }

    /**
     * Update worker last access time
     * @param {string} workerId - Worker ID
     * @returns {Promise<boolean>} Success status
     */
    async updateLastAccess(workerId) {
        try {
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_data.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'update_last_access',
                    worker_id: workerId
                })
            });

            const data = await response.json();
            return data.success || false;
        } catch (error) {
            console.error('Update last access error:', error);
            return false;
        }
    }

    /**
     * Check if worker exists and is active
     * @param {string} workerId - Worker ID
     * @returns {Promise<Object>} Verification result
     */
    async verifyWorker(workerId) {
        try {
            const response = await fetch(`https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api/worker_auth.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'verify',
                    worker_id: workerId
                })
            });

            const data = await response.json();
            
            return {
                exists: data.success || false,
                active: data.active || false,
                worker: data.worker || null,
                message: data.message || ''
            };
        } catch (error) {
            console.error('Verify worker error:', error);
            return {
                exists: false,
                active: false,
                worker: null,
                message: 'Error de conexión'
            };
        }
    }

    /**
     * Format file size for display
     * @param {number} bytes - File size in bytes
     * @returns {string} Formatted file size
     */
    formatFileSize(bytes) {
        if (!bytes || bytes === 0) return '0 B';
        
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Format date for display
     * @param {string} dateString - Date string
     * @returns {string} Formatted date
     */
    formatDate(dateString) {
        if (!dateString) return 'N/A';
        
        try {
            const date = new Date(dateString);
            return date.toLocaleDateString('es-ES', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch (error) {
            console.error('Date format error:', error);
            return dateString;
        }
    }

    /**
     * Get file icon based on extension
     * @param {string} filename - File name
     * @returns {string} Bootstrap icon class
     */
    getFileIcon(filename) {
        if (!filename) return 'bi-file';
        
        const extension = filename.toLowerCase().split('.').pop();
        
        const iconMap = {
            'pdf': 'bi-file-pdf',
            'doc': 'bi-file-word',
            'docx': 'bi-file-word',
            'xls': 'bi-file-excel',
            'xlsx': 'bi-file-excel',
            'ppt': 'bi-file-ppt',
            'pptx': 'bi-file-ppt',
            'jpg': 'bi-file-image',
            'jpeg': 'bi-file-image',
            'png': 'bi-file-image',
            'gif': 'bi-file-image',
            'txt': 'bi-file-text',
            'zip': 'bi-file-zip',
            'rar': 'bi-file-zip'
        };
        
        return iconMap[extension] || 'bi-file';
    }
}

// Global instance
window.workerAPI = new WorkerAPI();
