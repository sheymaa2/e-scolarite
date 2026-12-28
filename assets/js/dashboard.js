// Dashboard : deux petits effets au survol. Sans JavaScript, tous les chiffres restent lisibles.

// 1. Une bulle suit la souris et donne le nombre exact d'un morceau de graphique (attribut data-bulle)
const bulle = document.getElementById('bulle');
document.querySelectorAll('[data-bulle]').forEach((morceau) => {
    morceau.addEventListener('pointermove', (evenement) => {
        bulle.textContent = morceau.dataset.bulle;
        bulle.style.left = evenement.clientX + 'px';
        bulle.style.top = evenement.clientY + 'px';
        bulle.classList.add('visible');
    });
    morceau.addEventListener('pointerleave', () => bulle.classList.remove('visible'));
});

// 2. La colonne survolée est mise en avant ; en sortant, on revient au document le plus demandé
const colonnes = document.querySelectorAll('#colonnes-types .colonne');
const colonneDeDepart = document.querySelector('#colonnes-types .choisie');
const choisir = (choix) => colonnes.forEach((colonne) => colonne.classList.toggle('choisie', colonne === choix));
colonnes.forEach((colonne) => {
    colonne.addEventListener('pointerenter', () => choisir(colonne));
    colonne.addEventListener('pointerleave', () => choisir(colonneDeDepart));
});
