// ============================================
// CONFIGURACIÓN GLOBAL DE CLOUD-TEC
// ============================================

const CONFIG = {
    // Versión de la aplicación
    VERSION: '2.0.0',
    
    // Configuración de API
    API: {
        BASE_URL: '/api',
        TIMEOUT: 30000, // 30 segundos
    },
    
    // Configuración de autenticación
    AUTH: {
        SESSION_KEY: 'cloudtec_session',
        USER_KEY: 'cloudtec_user',
        REMEMBER_KEY: 'cloudtec_remember',
        SESSION_DURATION: 24 * 60 * 60 * 1000, // 24 horas
    },
    
    // Credenciales por defecto (solo para desarrollo)
    DEMO: {
        USERNAME: 'admin',
        PASSWORD: 'admin123',
    },
    
    // Rutas de la aplicación
    ROUTES: {
        LOGIN: 'index.html',
        DASHBOARD: 'dashboard.html',
        PROFILE: 'profile.html',
        SETTINGS: 'settings.html',
    },
    
    // Mensajes del sistema
    MESSAGES: {
        LOGIN_SUCCESS: 'Inicio de sesión exitoso',
        LOGIN_ERROR: 'Usuario o contraseña incorrectos',
        SESSION_EXPIRED: 'Su sesión ha expirado',
        NETWORK_ERROR: 'Error de conexión. Verifique su internet',
        GENERIC_ERROR: 'Ha ocurrido un error inesperado',
    },
};

// ============================================
// UTILIDADES GLOBALES
// ============================================

const Utils = {
    // Validar email
    isValidEmail: (email) => {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },
    
    // Formatear fecha
    formatDate: (date) => {
        return new Date(date).toLocaleString('es-ES', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    },
    
    // Formatear bytes
    formatBytes: (bytes, decimals = 2) => {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    },
    
    // Debounce para optimizar llamadas
    debounce: (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    // Mostrar notificación
    showNotification: (message, type = 'info', duration = 3000) => {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span class="notification-icon">${Utils.getNotificationIcon(type)}</span>
            <span class="notification-message">${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, duration);
    },
    
    getNotificationIcon: (type) => {
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️',
        };
        return icons[type] || icons.info;
    },
};

// ============================================
// GESTIÓN DE SESIONES
// ============================================

const Session = {
    // Crear sesión
    create: (userData) => {
        const session = {
            user: userData,
            created: Date.now(),
            expires: Date.now() + CONFIG.AUTH.SESSION_DURATION,
        };
        
        localStorage.setItem(CONFIG.AUTH.SESSION_KEY, JSON.stringify(session));
        localStorage.setItem(CONFIG.AUTH.USER_KEY, JSON.stringify(userData));
        
        return session;
    },
    
    // Obtener sesión actual
    get: () => {
        try {
            const session = localStorage.getItem(CONFIG.AUTH.SESSION_KEY);
            return session ? JSON.parse(session) : null;
        } catch (e) {
            console.error('Error parsing session:', e);
            return null;
        }
    },
    
    // Verificar si hay sesión válida
    isValid: () => {
        const session = Session.get();
        return session && session.expires > Date.now();
    },
    
    // Obtener usuario actual
    getUser: () => {
        try {
            const user = localStorage.getItem(CONFIG.AUTH.USER_KEY);
            return user ? JSON.parse(user) : null;
        } catch (e) {
            return null;
        }
    },
    
    // Destruir sesión
    destroy: () => {
        localStorage.removeItem(CONFIG.AUTH.SESSION_KEY);
        localStorage.removeItem(CONFIG.AUTH.USER_KEY);
        
        // Mantener "recordar usuario" si existe
        const remember = localStorage.getItem(CONFIG.AUTH.REMEMBER_KEY);
        localStorage.clear();
        if (remember) {
            localStorage.setItem(CONFIG.AUTH.REMEMBER_KEY, remember);
        }
    },
    
    // Refrescar sesión
    refresh: () => {
        const session = Session.get();
        if (session) {
            session.expires = Date.now() + CONFIG.AUTH.SESSION_DURATION;
            localStorage.setItem(CONFIG.AUTH.SESSION_KEY, JSON.stringify(session));
        }
    },
};

// ============================================
// PROTECCIÓN DE RUTAS
// ============================================

const RouteGuard = {
    // Verificar acceso a página protegida
    protect: () => {
        if (!Session.isValid()) {
            window.location.replace(CONFIG.ROUTES.LOGIN);
            return false;
        }
        Session.refresh();
        return true;
    },
    
    // Redirigir si ya está autenticado
    redirectIfAuthenticated: () => {
        if (Session.isValid()) {
            window.location.replace(CONFIG.ROUTES.DASHBOARD);
            return true;
        }
        return false;
    },
};

// Exportar para uso en módulos (si se usa ES6)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { CONFIG, Utils, Session, RouteGuard };
}
