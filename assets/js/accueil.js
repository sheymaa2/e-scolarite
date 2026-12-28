// Accueil : les quatre documents arrivent et se posent, un peu éparpillés.
// Au défilement, ils s'éparpillent davantage.
// GSAP règle les déplacements et le défilement ; anime.js s'occupe des lettres du titre,
// et papier.js plie les feuilles.
(function () {
    const page = document.documentElement;
    const bandeau = document.getElementById('bandeau');
    const scene = document.getElementById('scene');
    const piste = document.getElementById('piste');
    const calme = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Sans les bibliothèques, ou si le visiteur préfère moins d'animations : la page reste fixe
    if (calme || !window.gsap || !window.ScrollTrigger || !window.anime) {
        page.classList.remove('accueil-anime', 'accueil-tenu');
        return;
    }
    gsap.registerPlugin(ScrollTrigger);

    // Place de chaque feuille dans l'image, en part de la largeur (de 0 à 1) ;
    // x, y, inclinaison : son milieu et son angle, tels que rendus dans Blender ;
    // profondeur : plus elle est grande, plus la feuille suit la souris
    const PLACES = {
        releve: { gauche: 0.02, droite: 0.36, x: 364, y: 499, inclinaison: 11, profondeur: 6 },
        convention: { gauche: 0.64, droite: 0.98, x: 1476, y: 499, inclinaison: -11, profondeur: 6 },
        reussite: { gauche: 0.46, droite: 0.77, x: 1106, y: 452, inclinaison: -4, profondeur: 11 },
        scolarite: { gauche: 0.23, droite: 0.56, x: 734, y: 448, inclinaison: 4, profondeur: 16 },
    };
    // Au repos, un peu éparpillées : décalage par rapport à l'éventail de l'image, en % de la scène
    const REPOS = {
        releve: { xPercent: -5, yPercent: -6, rotation: -7 },
        scolarite: { xPercent: -2, yPercent: 3, rotation: 8 },
        reussite: { xPercent: 2, yPercent: -5, rotation: -7 },
        convention: { xPercent: 6, yPercent: 2, rotation: 8 },
    };
    // Au défilement, bien plus loin. x : écart avec le milieu du bandeau, en part de sa largeur ;
    // y : hauteur dans le bandeau (0 en haut, 1 en bas) ; angle en degrés
    const EPARPILLEES = {
        ecran: {
            releve: { x: -0.41, y: 0.36, angle: -34 },
            convention: { x: 0.41, y: 0.38, angle: 32 },
            reussite: { x: 0.25, y: 0.8, angle: -22 },
            scolarite: { x: -0.24, y: 0.78, angle: 19 },
        },
        telephone: {
            releve: { x: -0.52, y: 0.64, angle: -32 },
            convention: { x: 0.52, y: 0.62, angle: 30 },
            reussite: { x: 0.3, y: 0.86, angle: -20 },
            scolarite: { x: -0.28, y: 0.84, angle: 17 },
        },
    };

    // Force du courant d'air qui plie les feuilles ; GSAP la fait monter à l'arrivée
    const etat = { air: 0 };

    // ---------- Les feuilles : du papier souple (papier.js) ----------
    const feuilles = [...scene.querySelectorAll('[data-feuille]')].map(function (calque, rang) {
        const image = calque.querySelector('img');
        const toile = document.createElement('canvas');
        const place = PLACES[calque.dataset.feuille];
        const largeur = place.droite - place.gauche;
        // La toile couvre seulement sa feuille : bien moins de pixels à déplacer
        Object.assign(toile.style, { position: 'absolute', left: place.gauche * 100 + '%', width: largeur * 100 + '%' });
        return {
            calque, image, toile, rang, nom: calque.dataset.feuille, largeur, ...place,
            papier: null, pli: 0, elan: 0, coin: 0, elanCoin: 0, avant: null,
        };
    });

    function dimensionner() {
        const scenePx = Math.min(1840, scene.clientWidth * Math.min(window.devicePixelRatio, 2));
        feuilles.forEach(function (f) {
            f.toile.width = Math.round(scenePx * f.largeur);
            f.toile.height = Math.round(scenePx * 860 / 1840);
        });
    }

    // Où en est la feuille : ses déplacements GSAP, en part de la scène
    function position(f) {
        const lire = (element, nom) => Number(gsap.getProperty(element, nom)) || 0;
        return {
            x: lire(f.calque, 'xPercent') / 100 + lire(f.toile, 'xPercent') / 100 * f.largeur,
            y: lire(f.calque, 'yPercent') / 100 + lire(f.toile, 'yPercent') / 100,
            angle: lire(f.calque, 'rotation') + lire(f.toile, 'rotation'),
        };
    }

    // Un ressort amorti : le papier dépasse un peu sa cible, puis se pose
    function ressort(f, valeur, elan, cible, raideur, frein, duree) {
        f[elan] += ((cible - f[valeur]) * raideur - f[elan] * frein) * duree;
        f[valeur] += f[elan] * duree;
    }

    const borner = gsap.utils.clamp(-1, 1);

    let rythme = 16;       // durée moyenne d'une image, en millisecondes
    let tour = 0;

    // Appelée à chaque image par GSAP (temps et delta viennent de gsap.ticker)
    function bouger(temps, delta) {
        // Ordinateur lent : on redessine une feuille sur deux à chaque image. Les déplacements restent fluides.
        rythme += (Math.min(delta, 100) - rythme) * 0.08;
        const lent = rythme > 19;
        tour++;

        const duree = Math.min(delta / 1000, 1 / 30);
        feuilles.forEach(function (f) {
            const ici = position(f);
            const avant = f.avant || ici;
            f.avant = ici;
            // L'air freine la feuille : plus elle va vite, plus elle se courbe
            const vite = borner(((ici.x - avant.x) * 0.5 - (ici.y - avant.y) * 0.9) / duree * 0.8);
            const tourne = borner((ici.angle - avant.angle) / duree / 90);

            // Courant d'air lent et irrégulier : des rythmes qui ne retombent jamais ensemble
            const t = temps + f.rang * 7.3;
            const souffle = Math.sin(t * 0.83) * 0.55 + Math.sin(t * 1.37 + 1.1) * 0.3 + Math.sin(t * 2.11 + 4) * 0.15;
            const retard = Math.sin((t - 0.45) * 0.83) * 0.5 + Math.sin(t * 1.71 + 2.4) * 0.35;

            ressort(f, 'pli', 'elan', souffle * 13 * etat.air + vite * 30, 60, 8, duree);
            // Le coin est plus souple : il part après le reste et se pose en dernier
            ressort(f, 'coin', 'elanCoin', (retard * 20 + 6) * etat.air + vite * 34 + tourne * 26, 34, 4.5, duree);

            if (lent && (tour + f.rang) % 2) {
                return;
            }
            const angle = 0.55 + Math.sin(t * 0.31) * 0.35;   // direction du pli : elle tourne très lentement
            f.papier.dessiner(f.pli, f.coin, angle * (f.rang % 2 ? 1 : -1));
        });
    }

    // ---------- Le titre, lettre par lettre (anime.js) ----------
    const titre = bandeau.querySelector('.bandeau-titre');

    function preparerTitre() {
        const texte = titre.textContent.trim();
        titre.setAttribute('aria-label', texte);   // un lecteur d'écran lit le titre d'un seul trait
        titre.textContent = '';
        texte.split(' ').forEach(function (mot, i) {
            const bloc = document.createElement('span');
            bloc.className = 'mot';
            bloc.setAttribute('aria-hidden', 'true');
            [...mot].forEach(function (lettre) {
                const span = document.createElement('span');
                span.className = 'lettre';
                span.textContent = lettre;
                bloc.append(span);
            });
            titre.append(i ? ' ' : '', bloc);
        });
    }

    function animerTitre() {
        anime({
            targets: titre.querySelectorAll('.lettre'),
            translateY: ['0.6em', 0],
            opacity: [0, 1],
            duration: 700,
            delay: anime.stagger(18),
            easing: 'easeOutExpo',
        });
    }

    // Déplacement qui amène une feuille de l'éventail à sa place éparpillée, en % de la toile
    function trajet(f, place) {
        const milieu = (f.gauche + f.droite) / 2;
        return {
            xPercent: () => {
                // Sur les côtés, assez loin pour ne pas passer sous le texte
                const ecart = Math.abs(place.x) > 0.35 && window.innerWidth > 767
                    ? Math.sign(place.x) * Math.max(Math.abs(place.x) * bandeau.clientWidth, 540)
                    : place.x * bandeau.clientWidth;
                return (ecart / scene.clientWidth + 0.5 - milieu) / f.largeur * 100;
            },
            yPercent: () => ((place.y * bandeau.clientHeight - scene.offsetTop) / scene.clientHeight - 0.55) * 100,
            rotation: place.angle,
        };
    }

    // ---------- L'arrivée : un seul mouvement (GSAP) ----------
    // Les feuilles partent d'une pile au milieu et se posent, un peu éparpillées
    function arriver() {
        gsap.timeline({ defaults: { ease: 'power3.out' } })
            .call(animerTitre, null, 0.1)
            .from('.bandeau-texte', { y: 18, autoAlpha: 0, duration: 0.7 }, 0.3)
            .to(etat, { air: 1, duration: 1.6, ease: 'sine.inOut' }, 0.2);

        feuilles.forEach(function (f) {
            const milieu = (f.gauche + f.droite) / 2;
            // Chaque feuille tourne autour de son propre milieu
            gsap.set(f.calque, { transformOrigin: milieu * 100 + '% 55%' });
            gsap.set(f.toile, { transformOrigin: '50% 55%' });

            const depart = { xPercent: (0.5 - milieu) * 100, yPercent: 32, rotation: 0 };
            gsap.fromTo(f.calque, depart, { ...REPOS[f.nom], duration: 1.6, ease: 'power3.out', delay: 0.15 + f.rang * 0.07 });
            gsap.from(f.calque, { autoAlpha: 0, duration: 0.45, delay: 0.15 + f.rang * 0.07 });
        });
    }

    // ---------- Au défilement : les feuilles s'éparpillent davantage, et reviennent si on remonte ----------
    function suivreLeDefilement() {
        const envol = gsap.timeline({
            defaults: { ease: 'power1.out', duration: 1 },
            scrollTrigger: {
                // scrub: true = les feuilles suivent le défilement sans aucun retard.
                // Elles ont fini un peu avant que le bandeau ne reparte.
                trigger: piste, start: 'top top', scrub: true, invalidateOnRefresh: true,
                end: () => '+=' + Math.max((piste.offsetHeight - bandeau.offsetHeight) * 0.85, bandeau.offsetHeight * 0.4),
            },
        });
        const places = window.innerWidth > 767 ? EPARPILLEES.ecran : EPARPILLEES.telephone;
        feuilles.forEach((f) => envol.to(f.toile, trajet(f, places[f.nom]), 0));
        // Rien n'est dessiné quand la scène est hors de l'écran
        ScrollTrigger.create({
            trigger: piste, start: 'top bottom', end: 'bottom top',
            onToggle: ({ isActive }) => (isActive ? gsap.ticker.add(bouger) : gsap.ticker.remove(bouger)),
        });
    }

    // ---------- Parallaxe : chaque plan avance à sa vitesse ----------
    function parallaxe() {
        // Quand le bandeau s'en va : le titre traîne derrière, les feuilles de devant partent plus vite
        const depart = { trigger: piste, start: 'bottom bottom', end: 'bottom top', scrub: true };
        gsap.to('.bandeau-presentation', { y: 170, ease: 'none', scrollTrigger: depart });
        feuilles.forEach((f) => gsap.to(f.toile, { y: -11 * f.profondeur, ease: 'none', scrollTrigger: depart }));

        // data-parallaxe="60" : l'élément arrive 60 px plus bas, et rejoint sa place exacte avec sa section.
        // Sur téléphone, les blocs sont les uns sous les autres : le mouvement est réduit.
        const force = window.innerWidth > 991 ? 1 : 0.3;
        document.querySelectorAll('[data-parallaxe]').forEach(function (element) {
            gsap.fromTo(element, { y: Number(element.dataset.parallaxe) * force }, {
                y: 0, ease: 'none',
                scrollTrigger: { trigger: element.closest('section'), start: 'top bottom', end: 'clamp(top 15%)', scrub: true },
            });
        });
    }

    // ---------- À la souris : les feuilles se déplacent selon leur profondeur ----------
    function suivreLaSouris() {
        if (!window.matchMedia('(hover: hover)').matches) return;
        const suivis = feuilles.map((f) => ({
            x: gsap.quickTo(f.calque, 'x', { duration: 0.9, ease: 'power3.out' }),
            y: gsap.quickTo(f.calque, 'y', { duration: 0.9, ease: 'power3.out' }),
            profondeur: f.profondeur,
        }));
        bandeau.addEventListener('pointermove', function (e) {
            const x = e.clientX / window.innerWidth - 0.5;
            const y = e.clientY / window.innerHeight - 0.5;
            suivis.forEach(function (s) {
                s.x(x * s.profondeur * 2);
                s.y(y * s.profondeur);
            });
        });
    }

    // ---------- Départ, une fois les images prêtes ----------
    Promise.all([...scene.querySelectorAll('img')].map((image) => image.decode())).then(function () {
        feuilles.forEach(function (f) {
            f.papier = window.creerPapier(f.toile, f.image, f);
            if (!f.papier) {
                throw new Error('WebGL absent');
            }
        });
        dimensionner();
        feuilles.forEach((f) => f.image.replaceWith(f.toile));
        window.addEventListener('resize', dimensionner);
        preparerTitre();
        page.classList.remove('accueil-anime');
        arriver();
        suivreLeDefilement();
        parallaxe();
        suivreLaSouris();
    }).catch(function () {
        page.classList.remove('accueil-anime', 'accueil-tenu');   // une image manque : on montre la page telle quelle
    });
})();
