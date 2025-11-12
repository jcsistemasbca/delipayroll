// Delipayroll Utilities - Helper Functions

class DelipayrollUtils {
    
    // Date and Time utilities
    static formatDate(date, options = {}) {
        if (!date) return '';
        
        const defaultOptions = {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        };
        
        const formatOptions = { ...defaultOptions, ...options };
        return new Date(date).toLocaleDateString('es-ES', formatOptions);
    }
    
    static formatDateTime(date) {
        if (!date) return '';
        return new Date(date).toLocaleString('es-ES');
    }
    
    static getWeekRange(weekString) {
        // Convert "2024-W30" to date range
        const [year, week] = weekString.split('-W');
        const jan1 = new Date(year, 0, 1);
        const days = (week - 1) * 7;
        const startDate = new Date(jan1.getTime() + days * 24 * 60 * 60 * 1000);
        const endDate = new Date(startDate.getTime() + 6 * 24 * 60 * 60 * 1000);
        
        return {
            start: startDate,
            end: endDate,
            formatted: `${this.formatDate(startDate)} - ${this.formatDate(endDate)}`
        };
    }
    
    // Validation utilities
    static validateEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    static validatePhone(phone) {
        // Colombian phone number validation
        const phoneRegex = /^[3][0-9]{9}$|^[6][0-9]{7}$/;
        return phoneRegex.test(phone.replace(/[\s-]/g, ''));
    }
    
    static validatePDF(file) {
        if (!file) return { valid: false, message: 'No se ha seleccionado archivo' };
        
        if (file.type !== 'application/pdf') {
            return { valid: false, message: 'Solo se permiten archivos PDF' };
        }
        
        if (file.size > CONFIG.MAX_FILE_SIZE) {
            return { valid: false, message: `El archivo excede el tamaño máximo de ${this.formatFileSize(CONFIG.MAX_FILE_SIZE)}` };
        }
        
        return { valid: true };
    }
    
    // File utilities
    static formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }
    
    // String utilities
    static capitalizeWords(str) {
        return str.replace(/\w\S*/g, txt => 
            txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase()
        );
    }
    
    static generateSlug(str) {
        return str
            .toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    
    static truncateText(text, maxLength = 50) {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    }
    
    // ID generation
    static generateId(prefix = '') {
        const timestamp = Date.now().toString(36);
        const random = Math.random().toString(36).substr(2, 5);
        return prefix ? `${prefix}_${timestamp}_${random}` : `${timestamp}_${random}`;
    }
    
    static generateWorkerId() {
        return this.generateId('W');
    }
    
    static generateDocumentId() {
        return this.generateId('D');
    }
    
    static generateManualId() {
        return this.generateId('M');
    }
    
    // Array utilities
    static sortByDate(array, dateField = 'createdAt', descending = true) {
        return array.sort((a, b) => {
            const dateA = new Date(a[dateField]);
            const dateB = new Date(b[dateField]);
            return descending ? dateB - dateA : dateA - dateB;
        });
    }
    
    static groupBy(array, key) {
        return array.reduce((groups, item) => {
            const group = item[key];
            groups[group] = groups[group] || [];
            groups[group].push(item);
            return groups;
        }, {});
    }
    
    static filterActive(array) {
        return array.filter(item => item.status === 'active');
    }
    
    // Local Storage utilities
    static saveToStorage(key, data) {
        try {
            localStorage.setItem(key, JSON.stringify(data));
            return true;
        } catch (error) {
            console.error('Error saving to localStorage:', error);
            return false;
        }
    }
    
    static loadFromStorage(key, defaultValue = null) {
        try {
            const item = localStorage.getItem(key);
            return item ? JSON.parse(item) : defaultValue;
        } catch (error) {
            console.error('Error loading from localStorage:', error);
            return defaultValue;
        }
    }
    
    static clearStorage(key) {
        try {
            localStorage.removeItem(key);
            return true;
        } catch (error) {
            console.error('Error clearing localStorage:', error);
            return false;
        }
    }
    
    // Export/Import utilities
    static exportToJSON(data, filename = 'delipayroll_export') {
        const dataStr = JSON.stringify(data, null, 2);
        const dataBlob = new Blob([dataStr], { type: 'application/json' });
        
        const link = document.createElement('a');
        link.href = URL.createObjectURL(dataBlob);
        link.download = `${filename}_${new Date().toISOString().split('T')[0]}.json`;
        link.click();
    }
    
    static importFromJSON(file) {
        return new Promise((resolve, reject) => {
            if (file.type !== 'application/json') {
                reject(new Error('Solo se permiten archivos JSON'));
                return;
            }
            
            const reader = new FileReader();
            reader.onload = (e) => {
                try {
                    const data = JSON.parse(e.target.result);
                    resolve(data);
                } catch (error) {
                    reject(new Error('Archivo JSON inválido'));
                }
            };
            reader.onerror = () => reject(new Error('Error leyendo el archivo'));
            reader.readAsText(file);
        });
    }
    
    // Statistics utilities
    static calculateStats(workers, documents) {
        const stats = {
            totalWorkers: workers.length,
            activeWorkers: workers.filter(w => w.status === 'active').length,
            inactiveWorkers: workers.filter(w => w.status === 'inactive').length,
            totalDocuments: documents.length,
            documentsThisWeek: 0,
            documentsThisMonth: 0,
            completionRate: 0
        };
        
        const now = new Date();
        const currentWeek = this.getCurrentWeekString();
        const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
        
        // Documents this week
        stats.documentsThisWeek = documents.filter(d => d.week === currentWeek).length;
        
        // Documents this month
        stats.documentsThisMonth = documents.filter(d => {
            const docDate = new Date(d.uploadedAt);
            const docMonth = `${docDate.getFullYear()}-${String(docDate.getMonth() + 1).padStart(2, '0')}`;
            return docMonth === currentMonth;
        }).length;
        
        // Completion rate (assuming 3 documents per active worker per week)
        const expectedDocs = stats.activeWorkers * 3;
        stats.completionRate = expectedDocs > 0 ? 
            Math.round((stats.documentsThisWeek / expectedDocs) * 100) : 0;
        
        return stats;
    }
    
    // Notification utilities
    static showNotification(title, message, type = 'info') {
        // Check if browser supports notifications
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(title, {
                body: message,
                icon: '/favicon.ico'
            });
        }
    }
    
    static requestNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }
    
    // Theme utilities
    static toggleTheme() {
        const currentTheme = document.body.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        document.body.setAttribute('data-theme', newTheme);
        localStorage.setItem('delipayroll_theme', newTheme);
    }
    
    static loadTheme() {
        const savedTheme = localStorage.getItem('delipayroll_theme') || 'dark';
        document.body.setAttribute('data-theme', savedTheme);
    }
    
    // Search utilities
    static searchWorkers(workers, query) {
        if (!query.trim()) return workers;
        
        const searchTerms = query.toLowerCase().split(' ');
        return workers.filter(worker => {
            const searchableText = [
                worker.name,
                worker.position,
                worker.phone,
                worker.address
            ].join(' ').toLowerCase();
            
            return searchTerms.every(term => searchableText.includes(term));
        });
    }
    
    // Print utilities
    static printSection(sectionId) {
        const section = document.getElementById(sectionId);
        if (!section) return;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Delipayroll - Reporte</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body { font-size: 12px; }
                    @media print { 
                        .no-print { display: none !important; }
                        .table { font-size: 10px; }
                    }
                </style>
            </head>
            <body>
                <div class="container-fluid">
                    <h2>Delipayroll - Reporte</h2>
                    <p>Fecha: ${new Date().toLocaleDateString('es-ES')}</p>
                    ${section.innerHTML}
                </div>
                <script>
                    window.onload = function() {
                        window.print();
                        window.close();
                    }
                </script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }
    
    // Performance utilities
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    static throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
    
    // Week utilities
    static getCurrentWeekString() {
        const now = new Date();
        const year = now.getFullYear();
        const week = this.getWeekNumber(now);
        return `${year}-W${String(week).padStart(2, '0')}`;
    }
    
    static getWeekNumber(date) {
        const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
        const dayNum = d.getUTCDay() || 7;
        d.setUTCDate(d.getUTCDate() + 4 - dayNum);
        const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
        return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
    }
}
