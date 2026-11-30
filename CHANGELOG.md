# Journal des modifications

Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

## [1.0.1] — 2026-11-30

### Modifié
- Code réorganisé en classes (`classes/`) : schéma unique des réglages qui pilote installation,
  désinstallation, enregistrement et formulaire ; validation, nettoyage HTML, import infobanner et
  préparation des diapositives isolés et testables. `pmtopbar.php` passe de 425 à 91 lignes.
- JavaScript raccourci (85 → 68 lignes), comportement identique.
- Le message d'erreur de couleur affiche le libellé du champ au lieu de la clé technique.
- Aucune clé de configuration renommée : mise à jour sans perte de réglages. HTML rendu identique à la 1.0.0.

### Corrigé
- Un message promo ne contenant qu'une espace insécable (`<p>&nbsp;</p>` ou caractère brut, fréquent
  après avoir vidé l'éditeur) affichait une diapositive vide.

### Ajouté
- `tests/run.php` : 44 tests de la logique pure, exécutables sans PrestaShop (PHP 7.4 → 8.1).

## [1.0.0] — 2026-11-30

### Ajouté
- Barre unique défilante : diapositive « avis » (étoiles au dixième, note, texte, texte court mobile, lien)
  et jusqu'à 4 messages promo en HTML.
- Chevrons, balayage tactile, défilement automatique réglable avec pause au survol / focus,
  arrêt après action du visiteur et respect de `prefers-reduced-motion`.
- Couleur de fond par type de diapositive, couleurs du texte et des étoiles réglables.
- Nettoyage du HTML collé (`aria-hidden`, classes, `data-*`, scripts).
- Reprise du message et de la couleur du module « infobanner » à l'installation.
- Lien vers l'auteur et la documentation dans la page de réglages.
