// Étapes d'une demande : une seule feuille traverse toute l'histoire.
// 1 le formulaire devient la feuille, 2 elle passe par l'email, 3 l'agent la vérifie et l'accepte, 4 le document généré arrive par email.
(function () {
    const film = document.getElementById('film');
    if (!film) {
        return;
    }
    if (!window.gsap) {      // GSAP n'est pas arrivé : les quatre textes suffisent
        document.documentElement.classList.remove('avec-film');
        return;
    }
    const $ = (id) => film.querySelector('#film-' + id);
    const FEUILLE = { x: 245, y: 102, width: 150, height: 196 };   // la feuille au milieu de l'image

    // ---------- Position de départ ----------
    gsap.set('#film-feuille', { svgOrigin: '75 98', x: FEUILLE.x, y: FEUILLE.y, autoAlpha: 0 });
    gsap.set('#film-main', { x: 700, y: 460, svgOrigin: '0 0' });
    gsap.set('#film-formulaire', { svgOrigin: '320 200' });
    gsap.set(['#film-enveloppe-dos', '#film-enveloppe-devant'], { y: 370, svgOrigin: '320 374' });
    gsap.set('#film-rabat-devant', { scaleY: 0, svgOrigin: '320 180' });
    gsap.set('#film-rabat-dos', { svgOrigin: '320 180' });
    gsap.set('#film-email', { y: 345 });
    gsap.set('#film-notification', { scale: 0, svgOrigin: '494 180' });
    gsap.set('#film-bureau', { y: 130 });
    gsap.set('#film-agent', { y: 390 });
    gsap.set('#film-mur > *', { y: -30, autoAlpha: 0 });
    gsap.set('#film-tasse', { y: -330, svgOrigin: '97 312' });
    gsap.set(['#film-tete', '#film-lunettes'], { svgOrigin: '320 180' });
    gsap.set('#film-etiquette', { scale: 0, svgOrigin: '104 158' });
    gsap.set('#film-ecran', { y: -340 });
    gsap.set('.film .coche-ligne', { scale: 0, transformOrigin: '50% 50%' });
    gsap.set(['#film-ecran-demande', '#film-ecran-generation', '#film-bouton-acceptee'], { autoAlpha: 0 });
    gsap.set('#film-avancement', { scaleX: 0, svgOrigin: '386 156' });
    gsap.set('#film-reponse', { scale: 0.3, autoAlpha: 0, svgOrigin: '320 200' });
    gsap.set('#film-accepte', { scale: 0, svgOrigin: '519 125' });
    gsap.set('.film .eclat', { autoAlpha: 0 });

    // Le bras a deux os de même longueur : épaule → coude → poing.
    // On choisit où va la main, le coude se calcule (triangle isocèle).
    const OS = 75;
    const bras = { x: 335, y: 250 };
    function placerBras() {
        const descente = gsap.getProperty('#film-agent', 'y');     // le bras suit le corps
        const epaule = { x: 248, y: 258 + descente };
        const poing = { x: bras.x, y: bras.y + descente - 8 };
        const dx = poing.x - epaule.x;
        const dy = poing.y - epaule.y;
        const distance = Math.hypot(dx, dy);
        const pli = -Math.sqrt(Math.max(0, OS * OS - distance * distance / 4));
        const coude = { x: (epaule.x + poing.x) / 2 + pli * dy / distance, y: (epaule.y + poing.y) / 2 - pli * dx / distance };
        // La manche s'arrête avant le poing, et laisse voir la chemise
        const avantBras = Math.hypot(poing.x - coude.x, poing.y - coude.y);
        const vers = (recul) => (poing.x - (poing.x - coude.x) * recul / avantBras) + ' ' + (poing.y - (poing.y - coude.y) * recul / avantBras);
        const trait = (classe, d) => film.querySelectorAll(classe).forEach((e) => e.setAttribute('d', d));
        trait('.bras-haut', 'M' + epaule.x + ' ' + epaule.y + ' L' + coude.x + ' ' + coude.y);
        trait('.bras-avant', 'M' + coude.x + ' ' + coude.y + ' L' + vers(30));
        trait('.bras-poignet', 'M' + vers(33) + ' L' + vers(14));
        trait('.bras-chemise', 'M' + vers(28) + ' L' + vers(19));
        $('bras-epaule').setAttribute('transform', 'translate(' + epaule.x + ' ' + epaule.y + ')');
        film.querySelectorAll('.bras-coude').forEach((e) => e.setAttribute('transform', 'translate(' + coude.x + ' ' + coude.y + ')'));
        $('main-souris').setAttribute('transform', 'translate(' + bras.x + ' ' + (bras.y + descente) + ')');
    }
    placerBras();

    const t = gsap.timeline({ paused: true, repeat: -1, repeatDelay: 0.15, defaults: { ease: 'power3.out' } });

    // ---------- Gestes réutilisés ----------
    const saisies = [];
    function ecrire(id, texte, duree, quand) {      // une frappe : lettre après lettre
        const saisie = { champ: $(id), texte, lettres: 0 };
        saisies.push(saisie);
        t.fromTo(saisie, { lettres: 0 }, { lettres: texte.length, duration: duree, ease: 'none' }, quand);
    }
    function aller(x, y, duree, quand) {
        t.to('#film-main', { x, y, duration: duree, ease: 'power2.inOut' }, quand);
    }
    function cliquer(quand) {
        t.to('#film-main', { scale: 0.84, duration: 0.09, ease: 'power2.in' }, quand)
            .to('#film-main', { scale: 1, duration: 0.28, ease: 'back.out(3)' }, '>');
    }
    function activer(id, quand, fin) {
        t.to(id, { fill: '#fff0bd', duration: 0.12 }, quand).to(id, { fill: '#f3f7ff', duration: 0.2 }, fin);
    }
    function appuyer(id, x, y, quand) {
        t.to(id, { scale: 0.94, svgOrigin: x + ' ' + y, duration: 0.09, ease: 'power2.in' }, quand)
            .to(id, { scale: 1, duration: 0.35, ease: 'back.out(3)' }, '>');
    }
    function eclater(id, quand) {                    // petits traits d'impact
        t.set(id, { autoAlpha: 1 }, quand)
            .fromTo(id + ' path', { strokeDasharray: 22, strokeDashoffset: 22 }, { strokeDashoffset: -22, duration: 0.5, ease: 'power2.out' }, quand)
            .set(id, { autoAlpha: 0 }, '>');
    }
    function fond(id, quand) {                       // le nouveau décor s'ouvre depuis la feuille
        t.fromTo(id, { attr: { r: 0 } }, { attr: { r: 410 }, duration: 0.75, ease: 'power2.inOut' }, quand);
    }
    // Un panneau (formulaire, email) se resserre et devient la feuille
    function devenirFeuille(panneau, carte, contenu, quand) {
        t.to(contenu, { autoAlpha: 0, duration: 0.16, ease: 'none' }, quand)
            .to(carte, { attr: { ...FEUILLE, rx: 6 }, duration: 0.5, ease: 'power3.inOut' }, quand + 0.06)
            .set(panneau, { autoAlpha: 0 }, quand + 0.56)
            .set('#film-feuille', { autoAlpha: 1 }, quand + 0.56)
            .fromTo('#film-feuille', { scaleX: 1.1, scaleY: 0.92 }, { scaleX: 1, scaleY: 1, duration: 0.6, ease: 'elastic.out(1, .5)' }, quand + 0.56)
            .fromTo('#film-coin', { scale: 0, svgOrigin: '129 21' }, { scale: 1, duration: 0.3 }, quand + 0.56);
    }

    // ---------- 1. Je remplis le formulaire ----------
    t.addLabel('etape1', 0)
        .fromTo('#film-formulaire', { y: 70, scale: 0.82, autoAlpha: 0 }, { y: 0, scale: 1, autoAlpha: 1, duration: 0.6, ease: 'back.out(1.5)' }, 0)
        .from('.film .champ', { y: 18, autoAlpha: 0, duration: 0.4, stagger: 0.06 }, 0.22);
    aller(330, 146, 0.6, 0.55);
    cliquer(1.12);
    activer('#film-case-email', 1.18, 2.05);
    ecrire('saisie-email', 'sara.alami@etu.uae.ac.ma', 0.8, 1.25);
    aller(250, 214, 0.28, 2.05);
    cliquer(2.32);
    activer('#film-case-apogee', 2.36, 2.85);
    ecrire('saisie-apogee', '22000101', 0.42, 2.42);
    aller(420, 214, 0.26, 2.85);
    cliquer(3.1);
    activer('#film-case-cin', 3.14, 3.6);
    ecrire('saisie-cin', 'ZT100101', 0.4, 3.2);
    aller(462, 284, 0.26, 3.62);
    cliquer(3.87);
    activer('#film-case-document', 3.9, 4.6);
    t.fromTo('#film-liste', { scaleY: 0, autoAlpha: 0, svgOrigin: '320 302' }, { scaleY: 1, autoAlpha: 1, duration: 0.25, ease: 'back.out(1.6)' }, 3.95);
    aller(300, 324, 0.32, 4.15);
    t.to('#film-choix', { fill: '#cfe0ff', duration: 0.1 }, 4.36);
    cliquer(4.5);
    t.set('#film-saisie-document', { textContent: 'Attestation de scolarité', opacity: 1 }, 4.58)
        .to('#film-liste', { scaleY: 0, autoAlpha: 0, duration: 0.16, ease: 'power2.in' }, 4.64);
    aller(318, 334, 0.26, 4.85);
    cliquer(5.15);
    appuyer('#film-bouton-envoyer', 248, 331, 5.17);
    aller(700, 460, 0.5, 5.4);
    t.to('#film-formulaire-ombre', { autoAlpha: 0, duration: 0.15 }, 5.45);
    devenirFeuille('#film-formulaire', '#film-formulaire-carte', '#film-formulaire-contenu', 5.45);

    // ---------- 2. Je confirme par email ----------
    t.addLabel('etape2', 6.05);
    fond('#film-fond-bleu', 6.05);
    t.to('#film-feuille', { y: -4, rotation: -5, duration: 0.5, ease: 'power2.out' }, 6.15)
        .to(['#film-enveloppe-dos', '#film-enveloppe-devant'], { y: 0, duration: 0.6, ease: 'back.out(1.25)' }, 6.2)
        .to('#film-feuille', { y: 180, rotation: 0, scale: 0.86, duration: 0.34, ease: 'power2.in' }, 6.78)
        // L'enveloppe encaisse le poids, puis se ferme
        .to(['#film-enveloppe-dos', '#film-enveloppe-devant'], { scaleY: 0.93, scaleX: 1.03, duration: 0.09, ease: 'power2.out' }, 7.1)
        .to(['#film-enveloppe-dos', '#film-enveloppe-devant'], { scaleY: 1, scaleX: 1, duration: 0.55, ease: 'elastic.out(1, .45)' }, 7.19)
        .to('#film-rabat-dos', { scaleY: 0, duration: 0.13, ease: 'power2.in' }, 7.3)
        .to('#film-rabat-devant', { scaleY: 1, duration: 0.2, ease: 'back.out(1.8)' }, 7.43)
        .set('#film-feuille', { autoAlpha: 0 }, 7.65)
        // Elle est arrivée dans la boîte email
        .to('#film-notification', { scale: 1, duration: 0.4, ease: 'back.out(3)' }, 7.75)
        .to(['#film-enveloppe-dos', '#film-enveloppe-devant'], { keyframes: { rotation: [0, -3, 3, -2, 1, 0] }, duration: 0.55, ease: 'none' }, 7.78)
        .to('#film-notification', { scale: 0, duration: 0.18, ease: 'power2.in' }, 8.5)
        .to('#film-rabat-devant', { scaleY: 0, duration: 0.14, ease: 'power2.in' }, 8.55)
        .to('#film-rabat-dos', { scaleY: 1, duration: 0.22, ease: 'back.out(1.6)' }, 8.69)
        .to('#film-email', { y: 0, duration: 0.7, ease: 'back.out(1.15)' }, 8.75)
        .from('#film-email-contenu > *', { y: 14, autoAlpha: 0, duration: 0.35, stagger: 0.07 }, 9);
    aller(388, 214, 0.55, 9.25);
    cliquer(10.1);
    appuyer('#film-bouton-confirmer', 305, 210, 10.12);
    eclater('#film-eclat-clic', 10.16);
    aller(700, 460, 0.5, 10.5);
    t.to(['#film-enveloppe-dos', '#film-enveloppe-devant'], { y: 370, duration: 0.45, ease: 'power2.in' }, 10.5);
    devenirFeuille('#film-email', '#film-email-carte', '#film-email-contenu', 10.55);

    // ---------- 3. Le service traite ma demande ----------
    t.addLabel('etape3', 11.15);
    fond('#film-fond-jaune', 11.15);
    t.to('#film-feuille', { x: 395, y: 34, scale: 0.8, rotation: 8, duration: 0.6, ease: 'power2.out' }, 11.25)
        .to('#film-bureau', { y: 0, duration: 0.5, ease: 'back.out(1.3)' }, 11.4)
        .to('#film-mur > *', { y: 0, autoAlpha: 1, duration: 0.45, ease: 'back.out(1.5)' }, 11.5)
        .to('#film-agent', { y: 0, duration: 0.65, ease: 'back.out(1.3)' }, 11.55)
        .to('#film-tasse', { y: 0, duration: 0.55, ease: 'bounce.out' }, 11.75)
        .to('#film-ecran', { y: 0, duration: 0.6, ease: 'back.out(1.1)' }, 11.6)
        // Le bras monte derrière le bureau, puis la main se pose sur la souris
        .set('#film-bras', { attr: { 'clip-path': 'none' } }, 12.15)
        .to(bras, { y: 334, duration: 0.25, ease: 'power2.in' }, 12.15)
        // La demande entre dans l'écran
        .to('#film-feuille', { y: 46, scale: 0.15, rotation: 0, duration: 0.32, ease: 'power2.in' }, 12.2)
        .set('#film-feuille', { autoAlpha: 0 }, 12.52)
        .set('#film-ecran-demande', { autoAlpha: 1 }, 12.5)
        .from('#film-ecran-demande > *', { y: 12, autoAlpha: 0, duration: 0.3, stagger: 0.06 }, 12.5)
        // L'agent vérifie, ligne après ligne : le regard d'abord, la coche ensuite
        .to('#film-tete', { x: 5, rotation: 4, duration: 0.35, ease: 'power2.inOut' }, 12.5)
        .to('#film-lunettes', { y: 8, duration: 1, ease: 'sine.in' }, 12.9);
    [[-4, 12.6], [0, 13.1], [4, 13.6]].forEach(([y, quand], n) => {
        t.to('#film-pupilles', { x: 5, y, duration: 0.12 }, quand)
            .to('#film-pupilles', { x: 9, duration: 0.28, ease: 'sine.inOut' }, quand + 0.12)
            .to('#film-coche-ligne-' + (n + 1), { scale: 1, duration: 0.35, ease: 'back.out(3)' }, quand + 0.38);
    });
    // Tout est bon : un hochement de tête, qui remonte les lunettes
    t.to('#film-tete', { y: 7, duration: 0.14, ease: 'power2.in' }, 14.15)
        .to('#film-tete', { y: 0, duration: 0.3, ease: 'back.out(2)' }, 14.29)
        .to('#film-lunettes', { y: 0, duration: 0.3, ease: 'back.out(3)' }, 14.29);
    // La souris sur le bureau et la main à l'écran bougent ensemble
    aller(490, 212, 0.55, 14.1);
    t.to(bras, { x: 325, duration: 0.55, ease: 'power2.inOut' }, 14.1)
        .to('#film-pupilles', { x: 8, y: 6, duration: 0.2 }, 14.3);
    cliquer(14.8);
    t.to('#film-doigts', { y: 3, duration: 0.08, yoyo: true, repeat: 1 }, 14.8);
    appuyer('#film-bouton-valider', 443, 209, 14.82);
    t.set('#film-bouton-acceptee', { autoAlpha: 1 }, 14.93)
        .to('#film-sourire', { attr: { d: 'M296 150c14 22 34 22 48 0z' }, fill: '#fff', duration: 0.2 }, 15);
    eclater('#film-eclat-valider', 14.93);
    aller(700, 460, 0.5, 15.2);
    // Le PDF se génère tout seul, puis sort de l'écran et s'écrit
    t.to('#film-ecran-demande', { autoAlpha: 0, duration: 0.15, ease: 'none' }, 15.4)
        .to('#film-ecran-generation', { autoAlpha: 1, duration: 0.15, ease: 'none' }, 15.5)
        .to('#film-avancement', { scaleX: 1, duration: 0.6, ease: 'power1.inOut' }, 15.55)
        .to('#film-pupilles', { y: 0, duration: 0.2 }, 15.5)
        .set('#film-feuille', { autoAlpha: 1 }, 16.15)
        .to('#film-ecran-generation', { autoAlpha: 0, duration: 0.15, ease: 'none' }, 16.15)
        .to('#film-feuille', { y: 40, scale: 1, rotation: 3, duration: 0.5, ease: 'back.out(1.6)' }, 16.15)
        .fromTo('.film .ligne', { scaleX: 0 }, { scaleX: 1, duration: 0.28, stagger: 0.12, ease: 'power2.out', immediateRender: false }, 16.25)
        .to('#film-etiquette', { scale: 1, duration: 0.4, ease: 'back.out(2.6)' }, 16.62)
        .to('#film-feuille', { x: FEUILLE.x, y: 60, rotation: -4, duration: 0.55, ease: 'power3.inOut' }, 16.85)
        .to(['#film-agent', '#film-bureau', '#film-tasse', '#film-ecran'], { y: 390, duration: 0.5, ease: 'power2.in' }, 16.8)
        .to('#film-mur > *', { y: -40, autoAlpha: 0, duration: 0.3, ease: 'power2.in' }, 16.85);

    // ---------- 4. Je reçois la réponse par email ----------
    t.addLabel('etape4', 17.2);
    fond('#film-fond-clair', 17.2);
    t.to('#film-reponse', { scale: 1, autoAlpha: 1, duration: 0.6, ease: 'back.out(1.35)' }, 17.5)
        .to('#film-feuille', { x: 432, y: 168, rotation: 9, scale: 0.86, duration: 0.7, ease: 'back.inOut(1.2)' }, 17.45)
        .from('#film-reponse-contenu > *', { y: 16, autoAlpha: 0, duration: 0.4, stagger: 0.09 }, 17.85)
        .from('#film-badge', { scale: 0, svgOrigin: '200 190', duration: 0.45, ease: 'back.out(2.4)' }, 18.15)
        .to('#film-accepte', { scale: 1, duration: 0.5, ease: 'back.out(2.2)' }, 18.55)
        .fromTo('#film-coche', { strokeDasharray: 48, strokeDashoffset: 48 }, { strokeDashoffset: 0, duration: 0.3, ease: 'power2.inOut' }, 18.7);
    eclater('#film-eclat-final', 18.75);
    // Un temps calme pour lire, puis on range tout pour recommencer
    t.to('#film-feuille', { rotation: 6, y: 164, duration: 1.7, ease: 'sine.inOut' }, 19)
        .to('#film-accepte', { scale: 0, duration: 0.25, ease: 'back.in(2)' }, 20.7)
        .to('#film-feuille', { scale: 0, rotation: 30, duration: 0.35, ease: 'back.in(1.4)' }, 20.75)
        .to('#film-reponse', { scale: 0.8, y: 40, autoAlpha: 0, duration: 0.32, ease: 'power2.in' }, 20.85);
    const DUREE = 21.4;
    // La caméra avance très lentement dans chaque scène ; les bulles du fond suivent moins vite
    t.fromTo('#film-bulles', { x: -10 }, { x: 14, duration: 6.8, ease: 'none' }, 0)
        // Le décor du début revient en fondu : la boucle ne se voit pas
        .set('#film-bulles', { x: -10 }, 8)
        .set(['#film-fond-bleu', '#film-fond-jaune'], { attr: { r: 0 } }, 18.9)
        .to('#film-fond-clair', { autoAlpha: 0, duration: 0.45, ease: 'none' }, 20.85)
        .to({}, { duration: 0.01 }, DUREE - 0.01);

    // ---------- Les textes à côté suivent le film ----------
    const etapes = [...document.querySelectorAll('[data-etape]')];
    const debuts = etapes.map((e, i) => t.labels['etape' + (i + 1)]);
    let courante = -1;
    t.eventCallback('onUpdate', function () {
        placerBras();
        saisies.forEach((s) => { s.champ.textContent = s.texte.slice(0, Math.round(s.lettres)); });
        const temps = t.time();
        if (finirIci && temps >= IMAGE_FINALE) {
            finirIci = false;
            arrete = true;
            regler();
        }
        const i = debuts.filter((d) => temps >= d).length - 1;
        const fin = debuts[i + 1] || DUREE;
        if (i !== courante) {
            courante = i;
            etapes.forEach((e, n) => e.classList.toggle('est-active', n === i));
        }
        etapes[i].style.setProperty('--avance', (temps - debuts[i]) / (fin - debuts[i]));
    });

    // ---------- Lecture : seulement quand on le voit ----------
    const bouton = document.getElementById('film-pause');
    const IMAGE_FINALE = 19.5;           // la réponse est affichée, rien ne bouge
    let finirIci = false;
    let arrete = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let visible = false;
    function regler() {
        t.paused(arrete || !visible);
        bouton.setAttribute('aria-label', arrete ? 'Lire l’animation' : 'Mettre l’animation en pause');
        bouton.firstElementChild.className = 'fa-solid ' + (arrete ? 'fa-play' : 'fa-pause');
    }
    if (arrete) {
        t.time(IMAGE_FINALE);     // moins d'animations : on montre la réponse, sans mouvement
    }
    // Sur la page du formulaire : dès qu'on commence à remplir, l'histoire se termine puis reste immobile
    const formulaire = document.getElementById('formulaire-demande');
    if (formulaire) {
        formulaire.addEventListener('focusin', () => { finirIci = true; });
    }
    bouton.addEventListener('click', function () {
        arrete = !arrete;
        finirIci = false;
        regler();
    });
    new IntersectionObserver(function ([entree]) {
        visible = entree.isIntersecting;
        regler();
    }, { threshold: 0.35 }).observe(film);
    placerBras();
    film.classList.add('est-pret');      // le dessin est en place, on peut le montrer
    window.filmEtapes = t;
})();
