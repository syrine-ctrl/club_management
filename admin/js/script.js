document.addEventListener('DOMContentLoaded', () => {
    console.log("Dashboard Admin chargé !");

    // Exemple : Animation au clic sur les boutons
    const buttons = document.querySelectorAll('.btn');
    
    buttons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const action = e.target.classList.contains('btn-accept') ? 'accepté' : 'refusé';
            const clubName = e.target.closest('tr').cells[0].innerText;
            
            if(confirm(`Voulez-vous vraiment ${action} le club : ${clubName} ?`)) {
                // Ici vous feriez un appel AJAX vers un fichier PHP pour mettre à jour la base
                alert(`Le club ${clubName} a été ${action}.`);
                e.target.closest('tr').style.opacity = '0.5';
            }
        });
    });
});