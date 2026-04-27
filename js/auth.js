// ============================================
// MÓDULO DE AUTENTICACIÓN
// ============================================

class AuthManager {
    constructor() {
        this.loginForm = document.getElementById('loginForm');
        this.usernameInput = document.getElementById('username');
        this.passwordInput = document.getElementById('password');
        this.rememberCheck = document.getElementById('rememberMe');
        this.loginButton = document.getElementById('loginButton');
        this.generalError = document.getElementById('generalError');
        
        this.init();
    }
    
    init() {
        // Verificar si ya está autenticado
        if (RouteGuard.redirectIfAuthenticated()) {
            return;
        }
        
        // Cargar usuario recordado
        this.loadRememberedUser();
        
        // Configurar event listeners
        this.setupEventListeners();
        
        // Configurar toggle de contraseña
        this.setupPasswordToggle();
    }
    
    loadRememberedUser() {
        const remembered = localStorage.getItem(CONFIG.AUTH.REMEMBER_KEY);
        if (remembered) {
            this.usernameInput.value = remembered;
            this.rememberCheck.checked = true;
        }
    }
    
    setupEventListeners() {
        if (this.loginForm) {
            this.loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }
        
        // Validación en tiempo real
        this.usernameInput?.addEventListener('input', () => this.validateUsername());
        this.passwordInput?.addEventListener('input', () => this.validatePassword());
        
        // Botón de "Olvidé mi contraseña"
        const forgotBtn = document.getElementById('forgotPassword');
        forgotBtn?.addEventListener('click', () => this.handleForgotPassword());
    }
    
    setupPasswordToggle() {
        const toggleBtn = document.getElementById('togglePassword');
        toggleBtn?.addEventListener('click', () => {
            const type = this.passwordInput.type === 'password' ? 'text' : 'password';
            this.passwordInput.type = type;
            
            const eyeIcon = toggleBtn.querySelector('.eye-icon');
            eyeIcon.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
    }
    
    validateUsername() {
        const username = this.usernameInput.value.trim();
        const errorElement = document.getElementById('usernameError');
        
        if (!username) {
            this.showInputError(this.usernameInput, errorElement, 'El usuario es requerido');
            return false;
        }
        
        if (username.length < 3) {
            this.showInputError(this.usernameInput, errorElement, 'Mínimo 3 caracteres');
            return false;
        }
        
        this.clearInputError(this.usernameInput, errorElement);
        return true;
    }
    
    validatePassword() {
        const password = this.passwordInput.value;
        const errorElement = document.getElementById('passwordError');
        
        if (!password) {
            this.showInputError(this.passwordInput, errorElement, 'La contraseña es requerida');
            return false;
        }
        
        if (password.length < 6) {
            this.showInputError(this.passwordInput, errorElement, 'Mínimo 6 caracteres');
            return false;
        }
        
        this.clearInputError(this.passwordInput, errorElement);
        return true;
    }
    
    showInputError(input, errorElement, message) {
        input.classList.add('error');
        input.classList.remove('success');
        errorElement.textContent = message;
    }
    
    clearInputError(input, errorElement) {
        input.classList.remove('error');
        input.classList.add('success');
        errorElement.textContent = '';
    }
    
    async handleLogin(event) {
        event.preventDefault();
        
        // Validar campos
        const isUsernameValid = this.validateUsername();
        const isPasswordValid = this.validatePassword();
        
        if (!isUsernameValid || !isPasswordValid) {
            return;
        }
        
        // Obtener valores
        const username = this.usernameInput.value.trim();
        const password = this.passwordInput.value;
        const remember = this.rememberCheck.checked;
        
        // Mostrar estado de carga
        this.setLoadingState(true);
        this.hideError();
        
        try {
            // Simular llamada a API (reemplazar con llamada real)
            const success = await this.authenticate(username, password);
            
            if (success) {
                // Guardar credenciales si "recordarme" está marcado
                if (remember) {
                    localStorage.setItem(CONFIG.AUTH.REMEMBER_KEY, username);
                } else {
                    localStorage.removeItem(CONFIG.AUTH.REMEMBER_KEY);
                }
                
                // Crear sesión
                Session.create({
                    username: username,
                    role: 'admin',
                    email: `${username}@cloudtec.local`,
                    lastLogin: new Date().toISOString(),
                });
                
                // Mostrar éxito y redirigir
                Utils.showNotification(CONFIG.MESSAGES.LOGIN_SUCCESS, 'success');
                
                setTimeout(() => {
                    window.location.href = CONFIG.ROUTES.DASHBOARD;
                }, 500);
            } else {
                throw new Error(CONFIG.MESSAGES.LOGIN_ERROR);
            }
        } catch (error) {
            this.showError(error.message);
            this.passwordInput.value = '';
            this.passwordInput.focus();
        } finally {
            this.setLoadingState(false);
        }
    }
    
    authenticate(username, password) {
        // Simulación de autenticación
        // Reemplazar con llamada real a API
        return new Promise((resolve) => {
            setTimeout(() => {
                const isValid = username === CONFIG.DEMO.USERNAME && 
                               password === CONFIG.DEMO.PASSWORD;
                resolve(isValid);
            }, 800);
        });
    }
    
    setLoadingState(isLoading) {
        if (isLoading) {
            this.loginButton.disabled = true;
            this.loginButton.innerHTML = `
                <span class="loading"></span>
                <span>Verificando...</span>
            `;
        } else {
            this.loginButton.disabled = false;
            this.loginButton.innerHTML = `
                <span>Iniciar Sesión</span>
                <span class="btn-arrow">→</span>
            `;
        }
    }
    
    showError(message) {
        if (this.generalError) {
            this.generalError.textContent = message;
            this.generalError.classList.add('show');
        }
    }
    
    hideError() {
        if (this.generalError) {
            this.generalError.classList.remove('show');
        }
    }
    
    handleForgotPassword() {
        Utils.showNotification(
            'Contacte al administrador del sistema para restablecer su contraseña.', 
            'info',
            5000
        );
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    new AuthManager();
});
