// Le détail d'une réclamation s'ouvre sous sa ligne, sans recharger la page.
// Le serveur prépare le détail (même lien qu'avant) ; on l'insère sous la ligne et on le garde :
// une réponse commencée n'est pas perdue si on ouvre une autre réclamation entre-temps.
(function () {
    const lignes = document.querySelectorAll('.ligne-reclamation');
    const sansMouvement = matchMedia('(prefers-reduced-motion: reduce)');
    let demandee = null;     // dernière ligne cliquée

    const lienDe = (ligne) => ligne.querySelector('a[aria-expanded]');
    const estOuverte = (ligne) => lienDe(ligne).getAttribute('aria-expanded') === 'true';

    /** Ligne de détail placée juste après la réclamation, si elle a déjà été chargée */
    const detailDe = (ligne) => {
        const suivante = ligne.nextElementSibling;
        return suivante && suivante.classList.contains('ligne-detail') ? suivante : null;
    };

    /** Ouvre ou referme le détail en faisant glisser sa hauteur */
    function basculer(ligne, ouvrir) {
        const detail = detailDe(ligne);
        const pli = detail.querySelector('.detail-pli');
        lienDe(ligne).setAttribute('aria-expanded', ouvrir);
        ligne.classList.toggle('table-active', ouvrir);
        pli.getAnimations().forEach((animation) => animation.cancel());
        detail.hidden = false;
        const hauteurs = ['0px', pli.scrollHeight + 'px'];
        pli.animate({ height: ouvrir ? hauteurs : hauteurs.reverse() },
            { duration: sansMouvement.matches ? 0 : 220, easing: 'ease-out' })
            .onfinish = () => { detail.hidden = !ouvrir; };
    }

    async function choisir(ligne) {
        demandee = ligne;
        if (estOuverte(ligne)) {
            basculer(ligne, false);
            return;
        }
        const adresse = lienDe(ligne).href;
        if (!detailDe(ligne)) {
            try {
                const page = new DOMParser().parseFromString(await (await fetch(adresse)).text(), 'text/html');
                const detail = page.querySelector('.ligne-detail');
                if (!detail) {
                    throw new Error('détail absent');
                }
                if (!detailDe(ligne)) {
                    ligne.after(document.importNode(detail, true));
                    detailDe(ligne).hidden = true;
                }
            } catch (erreur) {
                window.location.href = adresse;      // session terminée ou réseau coupé : page normale
                return;
            }
            if (demandee !== ligne) {
                return;      // une autre ligne a été cliquée pendant le chargement
            }
        }
        lignes.forEach((autre) => {
            if (autre !== ligne && estOuverte(autre)) {
                basculer(autre, false);
            }
        });
        basculer(ligne, true);
        history.replaceState(null, '', adresse);      // actualiser la page rouvre la même réclamation
    }

    lignes.forEach((ligne) => {
        ligne.addEventListener('click', (evenement) => {
            if (evenement.ctrlKey || evenement.metaKey || evenement.shiftKey) {
                return;      // ouvrir dans un nouvel onglet
            }
            evenement.preventDefault();
            if (getSelection().toString() === '') {      // on peut toujours copier un nom ou un numéro
                choisir(ligne);
            }
        });
    });

    // « Annuler » vide la réponse et referme le détail
    document.addEventListener('click', (evenement) => {
        const bouton = evenement.target.closest('[data-fermer]');
        if (bouton) {
            evenement.preventDefault();
            const detail = bouton.closest('.ligne-detail');
            detail.querySelector('textarea').value = '';
            basculer(detail.previousElementSibling, false);
        }
    });

    // Réponse refusée (vide ou trop longue) : retour direct dans le champ
    document.querySelector('.ligne-detail .is-invalid')?.focus();
})();
