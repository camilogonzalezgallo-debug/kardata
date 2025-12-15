
'use strict';
const CONFIG = {
    animationDuration: 500,
    notificationDuration: 4000,
    counterDuration: 2000
};

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Kardata System Initialized');
    
    initAnimations();
    initAlerts();
    initButtons();
    initForms();
    initTables();
    initModals();
    initTooltips();
});

// ===== ANIMACIONES DE ENTRADA =====
function initAnimations() {
    // Animar cards al cargar
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });

    // Animar stat-cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'scale(0.9)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1)';
            card.style.opacity = '1';
            card.style.transform = 'scale(1)';
        }, index * 80);
    });

    // Animar elementos de la tabla
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateX(-20px)';
        
        setTimeout(() => {
            row.style.transition = 'all 0.4s ease';
            row.style.opacity = '1';
            row.style.transform = 'translateX(0)';
        }, index * 50);
    });
}

// ===== SISTEMA DE ALERTAS =====
function initAlerts() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        // Agregar botón de cerrar
        const closeBtn = document.createElement('button');
        closeBtn.innerHTML = '×';
        closeBtn.style.cssText = `
            position: absolute;
            top: 8px;
            right: 12px;
            background: none;
            border: none;
            font-size: 28px;
            line-height: 1;
            cursor: pointer;
            opacity: 0.6;
            transition: opacity 0.3s;
        `;
        closeBtn.onmouseover = () => closeBtn.style.opacity = '1';
        closeBtn.onmouseout = () => closeBtn.style.opacity = '0.6';
        closeBtn.onclick = () => closeAlert(alert);
        
        alert.style.position = 'relative';
        alert.style.paddingRight = '40px';
        alert.appendChild(closeBtn);

        // Auto-cerrar después de 5 segundos
        setTimeout(() => closeAlert(alert), 5000);
    });
}

function closeAlert(alert) {
    alert.style.transition = 'all 0.4s ease';
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-10px)';
    setTimeout(() => alert.remove(), 400);
}

// ===== EFECTOS DE BOTONES =====
function initButtons() {
    const buttons = document.querySelectorAll('.btn');
    
    buttons.forEach(button => {
        // Crear overlay para efecto ripple
        button.style.position = 'relative';
        button.style.overflow = 'hidden';
        
        button.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            ripple.classList.add('ripple-effect');
            
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                background: rgba(255, 255, 255, 0.5);
                border-radius: 50%;
                transform: scale(0);
                animation: ripple-animation 0.6s ease-out;
                pointer-events: none;
            `;
            
            this.appendChild(ripple);
            
            setTimeout(() => ripple.remove(), 600);
        });

        // Efecto de loading SOLO para botones que NO son de tipo submit
        // Los botones de submit se manejan en cada página específica
        if (button.type !== 'submit' && !button.closest('form')) {
            button.addEventListener('click', function(e) {
                if (this.classList.contains('btn-loading')) return;
                
                const originalText = this.innerHTML;
                this.classList.add('btn-loading');
                this.disabled = true;
                this.innerHTML = '<span class="loading-spinner"></span> Cargando...';
                
                // Restaurar después de 2 segundos
                setTimeout(() => {
                    this.classList.remove('btn-loading');
                    this.disabled = false;
                    this.innerHTML = originalText;
                }, 2000);
            });
        }
    });
}

// Agregar estilos para ripple
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    .loading-spinner {
        display: inline-block;
        width: 14px;
        height: 14px;
        border: 2px solid rgba(255,255,255,0.3);
        border-top-color: white;
        border-radius: 50%;
        animation: spin 0.6s linear infinite;
        vertical-align: middle;
        margin-right: 8px;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);

// ===== VALIDACIÓN DE FORMULARIOS =====
function initForms() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            // Animación al enfocar
            input.addEventListener('focus', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 4px 12px rgba(14, 92, 173, 0.15)';
            });
            
            input.addEventListener('blur', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = 'none';
            });

            // Validación en tiempo real
            input.addEventListener('input', function() {
                if (this.checkValidity()) {
                    this.style.borderColor = '#10B981';
                } else if (this.value) {
                    this.style.borderColor = '#EF4444';
                }
            });
        });

        // Validación al enviar
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredInputs = form.querySelectorAll('[required]');
            
            requiredInputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.style.borderColor = '#EF4444';
                    
                    // Shake animation
                    input.style.animation = 'shake 0.5s';
                    setTimeout(() => input.style.animation = '', 500);
                }
            });

            if (!isValid) {
                e.preventDefault();
                showNotification('Por favor completa todos los campos requeridos', 'danger');
            }
        });
    });
}

// Agregar animación shake
const shakeStyle = document.createElement('style');
shakeStyle.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-10px); }
        75% { transform: translateX(10px); }
    }
`;
document.head.appendChild(shakeStyle);

// ===== INTERACTIVIDAD DE TABLAS =====
function initTables() {
    const tables = document.querySelectorAll('.table');
    
    tables.forEach(table => {
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            row.style.cursor = 'pointer';
            
            row.addEventListener('mouseenter', function() {
                this.style.background = 'linear-gradient(90deg, rgba(14, 92, 173, 0.08) 0%, transparent 100%)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.background = '';
            });
        });
    });
}

// ===== SISTEMA DE MODALES =====
function initModals() {
    const modals = document.querySelectorAll('[id^="modal"]');
    
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal(this);
            }
        });

        // Cerrar con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeModal(modal);
            }
        });
    });
}

function closeModal(modal) {
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.opacity = '1';
    }, 300);
}

// ===== TOOLTIPS =====
function initTooltips() {
    const elementsWithTitle = document.querySelectorAll('[title]');
    
    elementsWithTitle.forEach(element => {
        element.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = this.getAttribute('title');
            tooltip.style.cssText = `
                position: fixed;
                background: rgba(31, 41, 55, 0.95);
                color: white;
                padding: 8px 12px;
                border-radius: 6px;
                font-size: 13px;
                z-index: 99999;
                pointer-events: none;
                animation: fadeIn 0.2s ease;
                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            `;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
            
            this.addEventListener('mouseleave', () => tooltip.remove(), { once: true });
        });
    });
}

// ===== NOTIFICACIONES =====
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `alert ${type}`;
    
    const icons = {
        success: '✓',
        danger: '✕',
        warning: '⚠',
        info: 'ℹ'
    };
    
    notification.innerHTML = `
        <span style="font-size: 18px; margin-right: 12px;">${icons[type] || icons.info}</span>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 99999;
        min-width: 320px;
        max-width: 500px;
        animation: slideInRight 0.4s ease;
        box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    `;
    
    document.body.appendChild(notification);
    
    // Auto-cerrar
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.4s ease';
        setTimeout(() => notification.remove(), 400);
    }, CONFIG.notificationDuration);
}

// Agregar animaciones de notificación
const notificationStyle = document.createElement('style');
notificationStyle.textContent = `
    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(400px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    
    @keyframes slideOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(400px);
        }
    }
`;
document.head.appendChild(notificationStyle);

// ===== CONTADOR ANIMADO =====
function animateCounter(element, target, duration = CONFIG.counterDuration) {
    if (!element) return;
    
    const start = 0;
    const increment = target / (duration / 16);
    let current = start;

    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            element.textContent = target;
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current);
        }
    }, 16);
}

// ===== FILTRO DE TABLA =====
function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    
    if (!input || !table) return;

    input.addEventListener('keyup', function() {
        const filter = this.value.toUpperCase();
        const rows = table.getElementsByTagName('tr');
        let visibleCount = 0;

        for (let i = 1; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');
            let found = false;

            for (let j = 0; j < cells.length; j++) {
                const cell = cells[j];
                if (cell) {
                    const textValue = cell.textContent || cell.innerText;
                    if (textValue.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
            }

            if (found) {
                row.style.display = '';
                row.style.animation = 'fadeIn 0.3s ease';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        }

        // Mostrar mensaje si no hay resultados
        const noResults = table.querySelector('.no-results');
        if (noResults) noResults.remove();

        if (visibleCount === 0 && filter) {
            const tr = document.createElement('tr');
            tr.className = 'no-results';
            tr.innerHTML = `
                <td colspan="100%" style="text-align: center; padding: 40px; color: var(--gris-oscuro);">
                    🔍 No se encontraron resultados para "${this.value}"
                </td>
            `;
            table.querySelector('tbody').appendChild(tr);
        }
    });

    // Agregar icono de búsqueda
    input.style.paddingLeft = '40px';
    const searchIcon = document.createElement('span');
    searchIcon.textContent = '🔍';
    searchIcon.style.cssText = `
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 18px;
        pointer-events: none;
    `;
    
    input.parentElement.style.position = 'relative';
    input.parentElement.insertBefore(searchIcon, input);
}

// ===== CONFIRMACIÓN DE ACCIONES =====
function confirmAction(message, callback) {
    const modal = document.createElement('div');
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 99999;
        animation: fadeIn 0.3s ease;
    `;

    modal.innerHTML = `
        <div class="card" style="width: 400px; max-width: 90%; animation: scaleIn 0.3s ease;">
            <h3 style="margin-top: 0;">⚠️ Confirmación</h3>
            <p style="color: var(--gris-oscuro); margin: 16px 0 24px 0;">${message}</p>
            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button class="btn secondary" onclick="this.closest('[style*=fixed]').remove()">
                    Cancelar
                </button>
                <button class="btn danger" onclick="this.closest('[style*=fixed]').remove(); (${callback})()">
                    Confirmar
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Cerrar al hacer clic fuera
    modal.addEventListener('click', function(e) {
        if (e.target === this) this.remove();
    });
}

// ===== LOADING OVERLAY =====
function showLoading(message = 'Cargando...') {
    const overlay = document.createElement('div');
    overlay.id = 'loadingOverlay';
    overlay.innerHTML = `
        <div class="loading"></div>
        <p style="color: white; margin-top: 20px; font-weight: 600;">${message}</p>
    `;
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(11, 44, 74, 0.95);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 99999;
        animation: fadeIn 0.3s ease;
    `;
    document.body.appendChild(overlay);
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => overlay.remove(), 300);
    }
}

// ===== MODO OSCURO (OPCIONAL) =====
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('darkMode', isDark);
    
    showNotification(
        isDark ? '🌙 Modo oscuro activado' : '☀️ Modo claro activado',
        'info'
    );
}

// Cargar preferencia guardada
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
}

// ===== COPIAR AL PORTAPAPELES =====
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('📋 Copiado al portapapeles', 'success');
    }).catch(() => {
        showNotification('❌ Error al copiar', 'danger');
    });
}

// ===== SMOOTH SCROLL =====
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// ===== ESTADÍSTICAS EN TIEMPO REAL =====
function updateStats() {
    // Esta función puede ser usada para actualizar stats via AJAX
    console.log('📊 Actualizando estadísticas...');
}

// ===== EXPORTAR FUNCIONES GLOBALES =====
window.showNotification = showNotification;
window.confirmAction = confirmAction;
window.filterTable = filterTable;
window.toggleDarkMode = toggleDarkMode;
window.showLoading = showLoading;
window.hideLoading = hideLoading;
window.animateCounter = animateCounter;
window.copyToClipboard = copyToClipboard;
window.closeModal = closeModal;

// ===== LOG DE INICIALIZACIÓN =====
console.log(`
╔═══════════════════════════════════════╗
║                                       ║
║   🎓 KARDATA SYSTEM v1.0             ║
║   Sistema de Cargas Académicas       ║
║   ✓ JavaScript Cargado               ║
║   ✓ UI/UX Inicializado               ║
║                                       ║
╚═══════════════════════════════════════╝
`);

// ===== FIN DEL ARCHIVO =====