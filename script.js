// Graphiques avec Chart.js
document.addEventListener('DOMContentLoaded', function() {
    // Graphique des épreuves par type
    const epreuvesCtx = document.getElementById('epreuvesChart').getContext('2d');
    const epreuvesChart = new Chart(epreuvesCtx, {
        type: 'doughnut',
        data: {
            labels: ['CC', 'SN'],
            datasets: [{
                data: [8, 2], // Données basées sur votre base
                backgroundColor: [
                    '#10B981', // Vert pour CC
                    '#8B5FBF'  // Violet pour SN
                ],
                borderWidth: 2,
                borderColor: '#FFFFFF'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                },
                title: {
                    display: true,
                    text: 'Répartition des Épreuves par Type',
                    font: {
                        size: 16
                    }
                }
            },
            cutout: '60%'
        }
    });

    // Graphique des cours par niveau
    const coursCtx = document.getElementById('coursChart').getContext('2d');
    const coursChart = new Chart(coursCtx, {
        type: 'bar',
        data: {
            labels: ['Niveau 1', 'Niveau 2'],
            datasets: [{
                label: 'Nombre de Cours',
                data: [5, 2], // Données basées sur votre base
                backgroundColor: '#8B5FBF',
                borderColor: '#6B46C1',
                borderWidth: 2,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'Cours Condensés par Niveau',
                    font: {
                        size: 16
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Animation au scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.6s ease-out forwards';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observer les cartes de ressources
    document.querySelectorAll('.resource-card').forEach(card => {
        card.style.opacity = '0';
        observer.observe(card);
    });

    // Effet de particules pour le hero section
    createParticles();
});

// Effet de particules simples
function createParticles() {
    const hero = document.querySelector('.hero');
    if (!hero) return;

    for (let i = 0; i < 15; i++) {
        const particle = document.createElement('div');
        particle.style.cssText = `
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            top: ${Math.random() * 100}%;
            left: ${Math.random() * 100}%;
            animation: float 6s ease-in-out infinite;
            animation-delay: ${Math.random() * 5}s;
        `;
        hero.appendChild(particle);
    }

    // Ajouter le style d'animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); opacity: 0.5; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 0.8; }
        }
    `;
    document.head.appendChild(style);
}

// Compteur animé pour les statistiques
function animateCounters() {
    const counters = document.querySelectorAll('.stat-card h3');
    
    counters.forEach(counter => {
        const target = parseInt(counter.textContent);
        let count = 0;
        const duration = 2000;
        const increment = target / (duration / 16);
        
        const updateCount = () => {
            count += increment;
            if (count < target) {
                counter.textContent = Math.ceil(count);
                setTimeout(updateCount, 16);
            } else {
                counter.textContent = target;
            }
        };
        
        updateCount();
    });
}

// Lancer l'animation des compteurs quand la page est chargée
window.addEventListener('load', animateCounters);

// Smooth scroll pour les ancres
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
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

// Notification de téléchargement
document.querySelectorAll('.download-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        // Créer une notification
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--green-primary);
            color: white;
            padding: 1rem 2rem;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
        `;
        notification.textContent = '📥 Téléchargement commencé !';
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease-in forwards';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    });
});

// Ajouter les styles d'animation pour les notifications
const notificationStyles = document.createElement('style');
notificationStyles.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(notificationStyles);