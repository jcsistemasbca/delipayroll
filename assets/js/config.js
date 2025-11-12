/* Delipayroll Configuration */

// Application Configuration
const CONFIG = {
    APP_NAME: 'Delipayroll',
    VERSION: '1.0.0',
    
    // Backend Configuration
    BACKEND_URL: 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api',
    
    // Configuración alternativa para desarrollo
    // BACKEND_URL: 'https://delitrack-delipayroll.jbb2s5.easypanel.host/backend/api',
    
    // File upload settings
    MAX_FILE_SIZE: 10 * 1024 * 1024, // 10MB
    ALLOWED_FILE_TYPES: ['application/pdf'],
    
    // Date settings
    DATE_FORMAT: 'es-ES',
    TIMEZONE: 'America/Bogota',
    
    // Table settings
    ITEMS_PER_PAGE: 10,
    
    // Local storage keys
    STORAGE_KEYS: {
        WORKERS: 'delipayroll_workers',
        DOCUMENTS: 'delipayroll_documents',
        MANUALS: 'delipayroll_manuals',
        SETTINGS: 'delipayroll_settings'
    },
    
    // Worker positions (predefined list)
    POSITIONS: [
        'Gerente General',
        'Gerente de Recursos Humanos',
        'Supervisor',
        'Analista',
        'Asistente',
        'Desarrollador Senior',
        'Desarrollador Junior',
        'Diseñador UX/UI',
        'Contador',
        'Secretaria',
        'Seguridad',
        'Mantenimiento',
        'Otro'
    ],
    
    // Document types
    DOCUMENT_TYPES: {
        TIMECARD: {
            key: 'timecard',
            name: 'Tarjeta de Horas',
            icon: 'bi-clock',
            color: 'primary'
        },
        SUMMARY: {
            key: 'summary',
            name: 'Resumen de Horas',
            icon: 'bi-file-text',
            color: 'success'
        },
        PAYMENT: {
            key: 'payment',
            name: 'Comprobante de Pago',
            icon: 'bi-receipt',
            color: 'warning'
        }
    },
    
    // Status types
    STATUS_TYPES: {
        ACTIVE: { key: 'active', name: 'Activo', class: 'status-active' },
        INACTIVE: { key: 'inactive', name: 'Inactivo', class: 'status-inactive' },
        PENDING: { key: 'pending', name: 'Pendiente', class: 'status-pending' }
    },
    
    // Alert auto-hide duration (milliseconds)
    ALERT_DURATION: 5000,
    
    // Animation durations
    ANIMATION: {
        FAST: 200,
        MEDIUM: 300,
        SLOW: 500
    }
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CONFIG;
}
