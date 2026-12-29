<?php
/**
 * L'agent à son bureau, à côté du formulaire de connexion.
 * assets/js/connexion.js l'anime ; sans JavaScript, le dessin reste simplement immobile.
 * $scene : 'echec' (connexion refusée), 'info' (message, par exemple après la déconnexion) ou ''.
 */
?>
<div class="poste" id="poste" data-scene="<?= e($scene) ?>" aria-hidden="true">
<svg viewBox="90 -60 460 500" preserveAspectRatio="xMidYMax slice">
<g id="poste-fenetre"><clipPath id="poste-vitre"><rect x="111" y="4" width="120" height="110" rx="12"/></clipPath>
<g clip-path="url(#poste-vitre)"><path class="poste-ciel" d="M111 4h120v110H111z"/><circle class="poste-soleil" cx="200" cy="34" r="14" fill="#ffc83d"/><g class="poste-nuit"><path fill="#ffe9a8" d="M204 20a16 16 0 1 0 14 24 13 13 0 0 1-14-24z"/><g fill="#fff"><circle cx="132" cy="26" r="2"/><circle cx="154" cy="44" r="1.6"/><circle cx="138" cy="74" r="1.8"/><circle cx="192" cy="82" r="2"/></g></g>
<g class="poste-nuages" fill="#fff"><path id="poste-nuage-1" d="M120 92a9 9 0 0 1 4-17 13 13 0 0 1 24-3 10 10 0 0 1 8 20z"/><path id="poste-nuage-2" d="M180 58a7 7 0 0 1 3-13 10 10 0 0 1 18-2 8 8 0 0 1 6 15z"/></g></g>
<rect class="o" x="111" y="4" width="120" height="110" rx="12" fill="none"/><path class="l" d="M171 4v110M111 58h120"/></g>
<g id="poste-etagere"><path class="o" fill="#fff" d="M418 52h112v10H418z"/><path class="o" fill="#1e45c8" d="M430 10h16v42h-16z"/><path class="o" fill="#e8604c" d="M450 18h14v34h-14z"/><path class="o" fill="#2fbf71" d="M468 6h18v46h-18z"/><path class="o" fill="#fff" d="M494 16l14-4 9 38-14 3z"/></g>
<g id="poste-corps"><?php $prefixe = 'poste-'; require __DIR__ . '/agent.php'; ?></g>
<g><g id="poste-bras-g" transform="translate(0 270)"><path class="o" fill="#1e45c8" d="M262 152h46l8 260h-66z"/><path class="o" fill="#fff" d="M259 144h52v18h-52z"/><path class="o" fill="#f3b590" d="M262 146c-8-16-8-34 2-42 6-8 14-8 18-3 5-5 12-5 16 0 6-3 12 1 13 8 4 14 2 27-3 37z"/><path class="l" d="M282 102v18M298 102v18" style="stroke-width:3.5"/></g>
<g id="poste-bras-d" transform="translate(0 270)"><path class="o" fill="#1e45c8" d="M378 152h-46l-8 260h66z"/><path class="o" fill="#fff" d="M381 144h-52v18h52z"/><path class="o" fill="#f3b590" d="M378 146c8-16 8-34-2-42-6-8-14-8-18-3-5-5-12-5-16 0-6-3-12 1-13 8-4 14-2 27 3 37z"/><path class="l" d="M358 102v18M342 102v18" style="stroke-width:3.5"/></g></g>
<path class="o" fill="#b4632f" d="M-300 318h1240v400H-300z"/><path d="M-300 334h1240" stroke="#d2814a" stroke-width="10"/>
<g id="poste-ordinateur"><g id="poste-couvercle"><path class="o" fill="#dfe7f7" d="M226 238a10 10 0 0 1 10-10h168a10 10 0 0 1 10 10l8 104H218z"/>
<g id="poste-cadenas"><path id="poste-anse" class="l" d="M311 280v-9a9 9 0 0 1 18 0v9"/><rect id="poste-serrure" class="o" x="303" y="280" width="34" height="26" rx="6" fill="#ffc83d"/><circle cx="320" cy="293" r="3.5" fill="#0f1e5a"/></g></g>
<path class="o" fill="#fff" d="M200 340h240v10a8 8 0 0 1-8 8H208a8 8 0 0 1-8-8z"/></g>
<g id="poste-tasse"><path class="o" fill="#fff" d="M118 302h46v34a16 16 0 0 1-16 16h-14a16 16 0 0 1-16-16z"/><path class="l" d="M164 310h8a10 10 0 0 1 0 22h-8"/><path class="l poste-vapeur" d="M132 288c-6-8 6-12 0-20" style="stroke-width:4"/><path class="l poste-vapeur" d="M148 288c-6-8 6-12 0-20" style="stroke-width:4"/></g>
</svg></div>
