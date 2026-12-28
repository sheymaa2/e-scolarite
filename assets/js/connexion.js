// Page de connexion : l'agent à son bureau réagit à ce que l'on fait.
// Rien ici ne lit ni n'envoie le mot de passe : on regarde seulement si le champ est ouvert et si une touche est frappée.
(function () {
    const poste = document.getElementById('poste');
    const identifiant = document.getElementById('login');
    const motDePasse = document.getElementById('mot_de_passe');
    if (!poste || !window.gsap) {
        return;
    }
    const $ = (id) => poste.querySelector('#poste-' + id);
    const calme = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const formulaire = identifiant.form;
    const bouton = formulaire.querySelector('button[type="submit"]');
    const MAINS = [$('bras-g'), $('bras-d')];
    const MAINS_BASSES = 270;
    const SOURIRES = {
        normal: ['M302 156c10 12 28 12 38 0z', '#f3b590'],
        neutre: ['M304 159c10 3 24 3 34 0z', '#f3b590'],
        grand: ['M296 150c14 22 34 22 48 0z', '#ffffff'],
    };
    let cache = false;              // les mains sont devant les yeux
    let occupe = false;             // il répond à un refus ou salue
    let derniereAction = 0;         // pour ne pas distraire pendant la frappe

    gsap.set($('tete'), { svgOrigin: '320 180' });
    gsap.set($('bras-g'), { svgOrigin: '285 400' });
    gsap.set($('bras-d'), { svgOrigin: '355 400' });
    gsap.set($('corps'), { svgOrigin: '320 340' });
    gsap.set($('cadenas'), { svgOrigin: '320 293' });
    gsap.set($('anse'), { y: -7 });                    // cadenas ouvert

    // ---------- Gestes ----------
    // x et y entre -1 et 1 : les yeux partent d'abord, la tête suit
    function regarder(x, y) {
        const d = calme ? 0 : 1;
        gsap.to($('pupilles'), { x: x * 9, y: y * 7, duration: 0.2 * d, overwrite: 'auto' });
        gsap.to($('tete'), { x: x * 7, y: y * 4, rotation: x * 4, duration: 0.5 * d, ease: 'power2.out', overwrite: 'auto' });
    }
    function sourire(nom) {
        const [d, fill] = SOURIRES[nom];
        gsap.to($('sourire'), { attr: { d }, fill, duration: calme ? 0 : 0.25, overwrite: true });
    }
    function cligner() {
        gsap.fromTo($('pupilles'), { scaleY: 1 }, { scaleY: 0.1, transformOrigin: '50% 50%', duration: 0.08, yoyo: true, repeat: 1, overwrite: false });
    }
    function verrouiller(oui, couleur) {
        gsap.to($('anse'), { y: oui ? 0 : -7, duration: calme ? 0 : 0.22, ease: oui ? 'power3.in' : 'back.out(3)', overwrite: true });
        gsap.to($('serrure'), { fill: couleur || '#ffc83d', duration: 0.2, overwrite: true });
        if (oui && !calme) {
            gsap.fromTo($('cadenas'), { scale: 1 }, { scale: 1.18, duration: 0.12, delay: 0.2, yoyo: true, repeat: 1, overwrite: true });
        }
    }
    function suivreLaFrappe() {
        regarder(Math.min(1, 0.6 + identifiant.value.length * 0.025), 0.15);
    }

    // Mot de passe : il cache ses yeux, le cadenas se ferme
    function cacherLesYeux(oui) {
        if (cache === oui) return;
        cache = oui;
        gsap.to(MAINS, {
            x: 0, y: oui ? 0 : MAINS_BASSES, rotation: 0,
            duration: calme ? 0 : (oui ? 0.45 : 0.35), stagger: calme ? 0 : 0.06,
            ease: oui ? 'back.out(1.3)' : 'power2.in', overwrite: true,
        });
        verrouiller(oui);
        regarder(0, oui ? 0.3 : 0);
    }

    // Champ vide : il n'y a rien à cacher, il attend en regardant le champ
    function regarderMotDePasse() {
        cacherLesYeux(motDePasse.value !== '');
        if (!cache) regarder(0.75, 0.5);
    }

    // ---------- Le formulaire ----------
    identifiant.addEventListener('focus', suivreLaFrappe);
    motDePasse.addEventListener('focus', regarderMotDePasse);
    motDePasse.addEventListener('blur', () => cacherLesYeux(false));
    [identifiant, motDePasse].forEach((champ) => champ.addEventListener('input', function () {
        derniereAction = Date.now();
        sourire('normal');
        if (champ === identifiant) suivreLaFrappe();
        else regarderMotDePasse();
    }));
    bouton.addEventListener('pointerenter', function () {
        if (cache) return;
        regarder(0.9, 0.7);
    });
    // L'envoi n'est pas retardé : l'agent réagit pendant que la page suivante se charge
    formulaire.addEventListener('submit', function () {
        if (!identifiant.value || !motDePasse.value) return;
        cacherLesYeux(false);
        verrouiller(false, '#2fbf71');
        sourire('grand');
    });
    document.addEventListener('pointermove', function (e) {
        if (cache || occupe || Date.now() - derniereAction < 1500) return;
        const tete = $('tete').getBoundingClientRect();
        const borner = gsap.utils.clamp(-1, 1);
        regarder(borner((e.clientX - tete.x - tete.width / 2) / 420), borner((e.clientY - tete.y - tete.height / 2) / 320));
    });

    if (calme) {                     // moins d'animations : seulement les poses, sans mouvement
        if (poste.dataset.scene === 'echec') verrouiller(true, '#e8604c');
        if (document.activeElement === motDePasse) regarderMotDePasse();
        return;
    }

    // ---------- La vie du bureau ----------
    gsap.to($('corps'), { scaleY: 1.012, duration: 1.9, yoyo: true, repeat: -1, ease: 'sine.inOut' });          // il respire
    poste.querySelectorAll('.poste-vapeur').forEach(function (vapeur, i) {
        gsap.fromTo(vapeur, { y: 8, autoAlpha: 0 }, { keyframes: { y: [8, 0, -12], autoAlpha: [0, 1, 0] }, duration: 2.4, delay: i * 0.9, repeat: -1, ease: 'none' });
    });
    gsap.fromTo($('nuage-1'), { x: -60 }, { x: 125, duration: 26, repeat: -1, ease: 'none' }).progress(0.35);
    gsap.fromTo($('nuage-2'), { x: -110 }, { x: 65, duration: 38, repeat: -1, ease: 'none' }).progress(0.6);
    (function clignerPlusTard() {
        gsap.delayedCall(gsap.utils.random(2.2, 5), function () {
            if (!cache) cligner();
            clignerPlusTard();
        });
    })();

    // ---------- L'arrivée : courte, le bureau est déjà en place ----------
    if (poste.dataset.scene !== 'echec') {
        gsap.from($('agent'), { y: 36, autoAlpha: 0, duration: 0.5, ease: 'power2.out' });
    }
    if (poste.dataset.scene === 'echec') {       // connexion refusée : non de la tête, et le cadenas reste fermé
        occupe = true;
        verrouiller(true, '#e8604c');
        sourire('neutre');
        gsap.timeline({ delay: 0.35, onComplete: () => { occupe = false; } })
            .to($('tete'), { keyframes: { x: [0, -5, 5, -3, 0], rotation: [0, -2, 2, -1, 0] }, duration: 0.6, ease: 'none', overwrite: true })
            .to($('cadenas'), { keyframes: { x: [0, -3, 3, -2, 0] }, duration: 0.45, ease: 'none' }, 0.1)
            .add(() => { if (!cache) verrouiller(false); }, '+=1.2');
    } else if (poste.dataset.scene === 'info') { // à bientôt : il fait signe de la main
        occupe = true;
        sourire('grand');
        gsap.timeline({ delay: 1.1, onComplete: () => { occupe = false; if (!cache) sourire('normal'); } })
            .to($('bras-d'), { x: 72, y: 20, rotation: 8, duration: 0.45, ease: 'back.out(1.4)' })
            .to($('bras-d'), { rotation: 18, duration: 0.18, yoyo: true, repeat: 5, ease: 'sine.inOut' })
            .to($('bras-d'), { x: 0, y: MAINS_BASSES, rotation: 0, duration: 0.4, ease: 'power2.in' });
    }
    // Le champ peut déjà être ouvert quand le script démarre
    if (document.activeElement === motDePasse) regarderMotDePasse();
    else if (document.activeElement === identifiant && poste.dataset.scene !== 'echec') suivreLaFrappe();
})();
