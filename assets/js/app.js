// Scripts communs — e-Scolarité
// Chaque page ajoute ici, ou dans son propre fichier assets/js/<page>.js, son JavaScript.

// ---------- Mode clair / sombre ----------
// Bootstrap et style.css suivent l'attribut data-bs-theme de <html>, posé dans views/gabarit/entete.php.
(function () {
    const page = document.documentElement;
    const bouton = document.getElementById('theme-bouton');

    function afficherEtat() {
        bouton.setAttribute('aria-checked', page.dataset.bsTheme === 'dark' ? 'true' : 'false');
    }

    function changerTheme() {
        page.dataset.bsTheme = page.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem('escolarite-theme', page.dataset.bsTheme);
        } catch (e) { /* stockage bloqué : le choix vaut pour cette page seulement */ }
        afficherEtat();
    }

    bouton.addEventListener('click', function () {
        const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (document.startViewTransition && !reduit) {
            document.startViewTransition(changerTheme);   // fondu entre les deux thèmes
        } else {
            changerTheme();
        }
    });
    afficherEtat();
})();

// ---------- En-tête : l'îlot se resserre quand la page défile ----------
(function () {
    const ilot = document.getElementById('ilot');
    const nom = ilot.querySelector('.marque-nom');
    const sousTitre = ilot.querySelector('.marque-sous-titre');

    // Deux seuils différents : l'îlot n'hésite pas quand on s'arrête juste sur la limite
    function ajuster() {
        if (window.scrollY > 60) {
            ilot.classList.add('compact');
        } else if (window.scrollY < 20) {
            ilot.classList.remove('compact');
        }
    }

    // Vraies largeurs des deux textes, pour que l'animation parte et arrive au bon endroit
    // (le sous-titre est masqué sur petit écran : rien à mesurer)
    document.fonts.ready.then(function () {
        if (sousTitre.scrollWidth > 0) {
            ilot.style.setProperty('--largeur-texte', sousTitre.scrollWidth + 1 + 'px');
            ilot.style.setProperty('--largeur-nom', nom.offsetWidth + 'px');
        }
    });

    window.addEventListener('scroll', ajuster, { passive: true });
    ajuster();
})();

// ---------- Pilule de défilement ----------
// La classe avec-pilule est posée dans views/gabarit/entete.php (souris et grand écran).
(function () {
    const page = document.documentElement;
    if (!page.classList.contains('avec-pilule')) {
        return;
    }
    // aria-hidden : le clavier et les lecteurs d'écran utilisent le défilement normal de la page
    const defileur = document.createElement('div');
    defileur.className = 'defileur';
    defileur.setAttribute('aria-hidden', 'true');
    defileur.innerHTML = '<div class="defileur-capsule"><div class="defileur-pilule"></div></div>';
    document.body.append(defileur);
    const pilule = defileur.querySelector('.defileur-pilule');

    const MARGE = 3;        // espace entre la capsule et la pilule
    let course = 0;         // distance que la pilule peut parcourir
    let hauteur = 0;
    let prise = 0;          // endroit de la pilule où la souris l'a saisie

    function distancePage() {
        return page.scrollHeight - window.innerHeight;
    }

    function placer() {
        pilule.style.transform = 'translateY(' + window.scrollY / distancePage() * course + 'px)';
    }

    function mesurer() {
        defileur.hidden = distancePage() < 2;   // page courte : rien à faire défiler
        if (defileur.hidden) {
            return;
        }
        const place = defileur.clientHeight - 2 * MARGE;
        hauteur = Math.max(44, place * window.innerHeight / page.scrollHeight);
        course = place - hauteur;
        pilule.style.height = hauteur + 'px';
        placer();
    }

    function allerA(y, douceur) {
        const debut = defileur.getBoundingClientRect().top + MARGE;
        window.scrollTo({ top: (y - debut - prise) / course * distancePage(), behavior: douceur });
    }

    defileur.addEventListener('pointerdown', function (e) {
        if (e.button !== 0) {
            return;
        }
        e.preventDefault();
        const place = pilule.getBoundingClientRect();
        const surLaPilule = e.clientY >= place.top && e.clientY <= place.bottom;
        prise = surLaPilule ? e.clientY - place.top : hauteur / 2;
        if (!surLaPilule) {
            allerA(e.clientY, 'smooth');        // clic dans la capsule : la page y va
        }
        defileur.setPointerCapture(e.pointerId);
        defileur.classList.add('saisi');
    });
    defileur.addEventListener('pointermove', function (e) {
        if (defileur.classList.contains('saisi')) {
            allerA(e.clientY, 'instant');
        }
    });
    ['pointerup', 'pointercancel'].forEach(function (fin) {
        defileur.addEventListener(fin, () => defileur.classList.remove('saisi'));
    });

    window.addEventListener('scroll', placer, { passive: true });
    window.addEventListener('resize', mesurer);
    new ResizeObserver(mesurer).observe(document.body);   // la page change de hauteur (champs affichés, images)
    mesurer();
})();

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
