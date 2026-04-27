// ============================================
// ENHANCEMENTS ESPECÍFICOS DEL LOGIN
// ============================================

document.addEventListener('DOMContentLoaded', () => {
    // Prevenir envío del formulario por Enter en campos específicos
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && input.type !== 'submit') {
                e.preventDefault();
                const form = document.getElementById('loginForm');
                if (form) {
                    form.dispatchEvent(new Event('submit'));
                }
            }
        });
    });
    
    // Limpiar errores al enfocar campos
    inputs.forEach(input => {
        input.addEventListener('focus', () => {
            const errorElement = document.getElementById(input.id + 'Error');
            if (errorElement) {
                errorElement.textContent = '';
            }
            input.classList.remove('error');
        });
    });
    
    // Mostrar mensaje de bienvenida en consola
    console.log(`
    %c☁️ Cloud-TEC v${CONFIG.VERSION}
    %cSistema Profesional de Respaldo Automatizado
    %c━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
    `, 
    'color: #667eea; font-size: 16px; font-weight: bold;',
    'color: #764ba2; font-size: 12px;',
    'color: #999; font-size: 10px;'
    );
});
