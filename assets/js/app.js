// Scripts communs — e-Scolarité
// Chaque page ajoute ici, ou dans son propre fichier assets/js/<page>.js, son JavaScript.

// ---------- Formulaire de demande (ESCO-7) ----------
// Affiche seulement les champs propres au document choisi. Les blocs cachés sont aussi
// désactivés (disabled) : leurs champs ne sont pas envoyés avec le formulaire.
(function () {
    const choix = document.getElementById('type_document');
    if (!choix) {
        return; // pas sur la page du formulaire
    }
    const blocs = document.querySelectorAll('fieldset[data-document]');

    function afficherChampsDuDocument() {
        blocs.forEach(function (bloc) {
            const visible = bloc.dataset.document === choix.value;
            bloc.hidden = !visible;
            bloc.disabled = !visible;
        });
    }

    choix.addEventListener('change', afficherChampsDuDocument);
    afficherChampsDuDocument();

    // Convention : la date de fin ne peut pas précéder la date de début
    const debut = document.getElementById('date_debut');
    const fin = document.getElementById('date_fin');
    if (debut && fin) {
        debut.addEventListener('change', function () {
            if (debut.value) {
                fin.min = debut.value;
            }
        });
    }

    // Une erreur corrigée disparaît dès que l'étudiant modifie le champ
    document.getElementById('formulaire-demande').addEventListener('input', function (evenement) {
        const champ = evenement.target;
        if (!champ.classList.contains('is-invalid')) {
            return;
        }
        // Cases à cocher (semestres) : toutes les cases du groupe sont corrigées ensemble
        const groupe = champ.type === 'checkbox'
            ? document.querySelectorAll('input[name="' + champ.name + '"]')
            : [champ];
        groupe.forEach(function (c) { c.classList.remove('is-invalid'); });
        const conteneur = champ.closest('[class*="col"], .mb-3');
        const message = conteneur && conteneur.querySelector('.invalid-feedback');
        if (message && !conteneur.querySelector('.is-invalid')) {
            message.remove();
        }
    });
})();
