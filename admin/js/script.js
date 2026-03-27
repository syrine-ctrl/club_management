document.addEventListener('DOMContentLoaded', () => {
    console.log("🔥 Dashboard Admin Club Connect chargé avec succès !");

    // Sélection de tous les boutons d'action (Accepter/Refuser)
    const actionButtons = document.querySelectorAll('.btn-accept, .btn-refuse');
    
    actionButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault(); // Empêche le comportement par défaut si c'est un lien

            const isAccept = this.classList.contains('btn-accept');
            const actionLabel = isAccept ? 'Accepter' : 'Refuser';
            const row = this.closest('tr');
            const clubName = row.cells[0].innerText;

            // --- PHASE 1 : Feedback Visuel Immédiat ---
            // On transforme le bouton en "Chargement"
            const originalContent = this.innerHTML;
            this.innerHTML = `<i class="fas fa-spinner fa-spin"></i>`;
            this.style.pointerEvents = 'none'; // Désactive les clics pendant l'animation
            this.style.width = `${this.offsetWidth}px`; // Garde la même largeur

            // --- PHASE 2 : Simulation de traitement ---
            // On simule un délai réseau de 800ms pour faire "Pro"
            setTimeout(() => {
                
                // Animation de sortie de la ligne
                row.style.transition = "all 0.6s cubic-bezier(0.4, 0, 0.2, 1)";
                row.style.transform = "translateX(20px)";
                row.style.opacity = "0";

                // Suppression de la ligne après l'animation
                setTimeout(() => {
                    row.remove();
                    
                    // Optionnel : Afficher un petit toast (notification discrète)
                    showToast(`Le club "${clubName}" a été ${isAccept ? 'validé' : 'rejeté'}.`);
                    
                    // Mettre à jour les compteurs de statistiques dynamiquement
                    updateStatCount('new-clubs-count'); 
                }, 600);

            }, 800);
        });
    });

    // Fonction pour créer une notification "Toast" élégante
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'custom-toast';
        toast.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
        document.body.appendChild(toast);

        // Animation d'entrée et sortie du Toast
        setTimeout(() => toast.classList.add('show'), 100);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    // Petite fonction pour décrémenter les stats si nécessaire
    function updateStatCount(elementId) {
        const el = document.getElementById(elementId);
        if(el) {
            let count = parseInt(el.innerText);
            if(count > 0) el.innerText = count - 1;
        }
    }
});