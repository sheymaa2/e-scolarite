// Recherche en direct (AJAX) : la liste se met à jour pendant la saisie, sans bouton et sans recharger la page.
// On demande au serveur la même page avec les nouveaux filtres, puis on remplace seulement les morceaux qui changent.
(function () {
    const formulaire = document.getElementById('filtres');
    const resultats = document.getElementById('resultats');
    const morceaux = ['filtres-actions', 'filtres-erreur', 'resultats-nombre', 'resultats'];
    let attente = null;      // minuterie : on attend une courte pause dans la frappe
    let requete = null;      // requête en cours, annulée si une nouvelle recherche part

    async function chercher() {
        clearTimeout(attente);
        if (requete) {
            requete.abort();
        }
        const maRequete = requete = new AbortController();

        // Seuls les champs remplis vont dans l'adresse
        const filtres = new URLSearchParams();
        new FormData(formulaire).forEach((valeur, nom) => {
            if (valeur.trim() !== '') {
                filtres.set(nom, valeur.trim());
            }
        });
        const adresse = formulaire.action + (filtres.size ? '?' + filtres : '');

        resultats.classList.add('en-cours');
        try {
            const reponse = await fetch(adresse, { signal: maRequete.signal });
            const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
            if (!reponse.ok || !page.getElementById('resultats')) {
                window.location.href = adresse;      // session terminée, par exemple : page normale
                return;
            }
            morceaux.forEach((id) => {
                document.getElementById(id).innerHTML = page.getElementById(id).innerHTML;
            });
            // Bordure rouge des dates si la période n'est pas valable
            ['du', 'au'].forEach((id) => {
                document.getElementById(id).className = page.getElementById(id).className;
            });
            history.replaceState(null, '', adresse);     // l'adresse garde les filtres (actualiser, partager)
            resultats.classList.remove('en-cours');
        } catch (erreur) {
            if (erreur.name !== 'AbortError') {
                window.location.href = adresse;      // réseau coupé : le navigateur affiche son message
            }
        }
    }

    formulaire.addEventListener('input', (evenement) => {
        const champ = evenement.target;
        clearTimeout(attente);
        // Une année en cours de frappe (0002, 0020…) n'est pas encore une date
        if (champ.type === 'date' && champ.value !== '' && champ.value < '1900') {
            return;
        }
        attente = setTimeout(chercher, champ.type === 'search' ? 300 : 0);
    });

    // Touche Entrée
    formulaire.addEventListener('submit', (evenement) => {
        evenement.preventDefault();
        chercher();
    });

    // « Effacer les filtres » vide les champs et relance la recherche
    formulaire.addEventListener('click', (evenement) => {
        if (evenement.target.closest('#filtres-effacer')) {
            evenement.preventDefault();
            formulaire.querySelectorAll('input, select').forEach((champ) => { champ.value = ''; });
            document.getElementById('etudiant').focus();
            chercher();
        }
    });
})();
