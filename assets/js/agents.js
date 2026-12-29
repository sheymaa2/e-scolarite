// Panneau « Créer un agent » / « Modifier un agent ».
// Les boutons sont de vrais liens : le serveur prépare le formulaire (vide ou rempli avec l'agent choisi),
// on le récupère sans recharger la page et on l'affiche dans le panneau.
(function () {
    const element = document.getElementById('fenetreAgent');
    const panneau = new bootstrap.Offcanvas(element);

    document.querySelectorAll('[data-fenetre-agent]').forEach((lien) => {
        lien.addEventListener('click', async (evenement) => {
            // Ctrl + clic ou Cmd + clic : on laisse le navigateur ouvrir un nouvel onglet
            if (evenement.ctrlKey || evenement.metaKey || evenement.shiftKey) {
                return;
            }
            evenement.preventDefault();
            try {
                const reponse = await fetch(lien.href);
                const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
                element.innerHTML = page.getElementById('fenetreAgent').innerHTML;
                panneau.show(lien);
            } catch (erreur) {
                window.location.href = lien.href;      // session terminée ou réseau coupé : page normale
            }
        });
    });

    // Le curseur est prêt dans le premier champ
    element.addEventListener('shown.bs.offcanvas', () => document.getElementById('nom').focus());

    // Après fermeture, l'adresse redevient celle de la liste : actualiser ne rouvre pas le panneau
    element.addEventListener('hidden.bs.offcanvas', () => history.replaceState(null, '', element.querySelector('.btn-close').href));

    // Erreur de saisie, ou lien « Modifier » ouvert directement
    if (element.classList.contains('a-ouvrir')) {
        panneau.show();
    }
})();
