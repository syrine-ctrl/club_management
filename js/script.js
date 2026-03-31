/**
 * CLUB CONNECT - Script Unifié JavaScript (VERSION CORRIGÉE)
 */

document.addEventListener('DOMContentLoaded', () => {
    console.log("🔥 Club Connect Admin chargé avec succès !");

    initModals();
    initDropdowns();
    initToasts();
    initAnimations();
    initFormValidation();
    initTables();
    initNotifications();
});

/**
 * ============================================
 * MODALS
 * ============================================
 */
function initModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal(modal.id);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal:not(.hidden)').forEach(modal => {
                closeModal(modal.id);
            });
        }
    });
}

function openModal(id) {
    const m = document.getElementById(id);
    if (m) {
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const m = document.getElementById(id);
    if (m) {
        m.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

/**
 * ============================================
 * DROPDOWNS
 * ============================================
 */
function initDropdowns() {
    document.querySelectorAll('.dropdown-trigger').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const dropdown = trigger.nextElementSibling;

            document.querySelectorAll('.dropdown-content').forEach(d => {
                if (d !== dropdown) d.classList.remove('show');
            });

            dropdown?.classList.toggle('show');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.dropdown-content').forEach(d => {
            d.classList.remove('show');
        });
    });
}

/**
 * ============================================
 * TOASTS
 * ============================================
 */
let toastContainer = null;

function initToasts() {
    toastContainer = document.getElementById('toastContainer') || document.createElement('div');
    toastContainer.id = 'toastContainer';
    document.body.appendChild(toastContainer);
}

function showToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;

    toastContainer.appendChild(t);

    setTimeout(() => t.remove(), 3000);
}

/**
 * ============================================
 * 🔥 ANIMATIONS (CORRIGÉ)
 * ============================================
 */
function initAnimations() {
    console.log("✅ Animation SAFE chargée");

    const cards = document.querySelectorAll('.fade-in');

    cards.forEach((card, i) => {
        // Toujours visible
        card.style.opacity = "1";

        // Petite animation SAFE (sans disparition)
        card.style.transform = "translateY(10px)";
        setTimeout(() => {
            card.style.transition = "all 0.4s ease";
            card.style.transform = "translateY(0)";
        }, i * 100);
    });

    // Compteurs
    document.querySelectorAll('.counter-value').forEach(el => {
        const value = parseInt(el.textContent) || 0;
        animateCounter(el, value);
    });
}

/**
 * ✅ UNE SEULE VERSION (corrigé)
 */
function animateCounter(el, target, duration = 1000) {
    let start = 0;
    const stepTime = Math.abs(Math.floor(duration / target)) || 20;

    const timer = setInterval(() => {
        start++;
        el.textContent = start;

        if (start >= target) {
            el.textContent = target;
            clearInterval(timer);
        }
    }, stepTime);
}

/**
 * ============================================
 * FORM VALIDATION
 * ============================================
 */
function initFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (!form.checkValidity()) e.preventDefault();
        });
    });
}

/**
 * ============================================
 * TABLES
 * ============================================
 */
function initTables() {
    document.querySelectorAll('.table-search').forEach(input => {
        input.addEventListener('input', () => {
            const term = input.value.toLowerCase();
            document.querySelectorAll('tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    });
}

/**
 * ============================================
 * NOTIFICATIONS
 * ============================================
 */
function initNotifications() {
    const bell = document.querySelector('.notification-bell');
    bell?.addEventListener('click', () => {
        document.getElementById('notificationPanel')?.classList.toggle('hidden');
    });
}