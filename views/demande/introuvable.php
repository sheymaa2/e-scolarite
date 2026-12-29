<?php /** Demande inconnue ou d'un autre service (RG-16). Variables : $retour */ ?>
<div class="carte"><h1 class="h4">Demande introuvable</h1>
<p class="text-secondary">Cette demande n’existe pas ou n’appartient pas à votre service.</p>
<a class="btn btn-contour" href="<?= e($retour[0]) ?>"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i><?= e($retour[1]) ?></a></div>
