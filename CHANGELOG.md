# Journal des modifications

Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

## [1.0.2] - 2026-11-30

### Modifié
- Dans la page de réglages, la mention de l'auteur et le lien vers la documentation passent sous le
  formulaire, en petit texte gris. Les réglages restent seuls en haut de la page.

## [1.0.1] - 2026-11-30

### Modifié
- Le code est réorganisé en classes (`classes/`). Un schéma unique des réglages pilote l'installation,
  la désinstallation, l'enregistrement et le formulaire. La validation, le nettoyage HTML, l'import
  d'infobanner et la préparation des diapositives sont séparés et testables. `pmtopbar.php` passe de
  425 à 91 lignes.
- Le JavaScript passe de 85 à 68 lignes, sans changement de comportement.
- Le message d'erreur sur une couleur affiche le libellé du champ au lieu de la clé technique.
- Aucune clé de configuration n'est renommée, donc la mise à jour conserve les réglages. Le HTML rendu
  est identique à celui de la 1.0.0.

### Corrigé
- Un message promo qui ne contenait qu'une espace insécable (`<p>&nbsp;</p>` ou le caractère brut, ce qui
  arrive souvent après avoir vidé l'éditeur) affichait une diapositive vide.
- La page de réglages du back-office plantait avec « Cannot access protected property PmTopBar::$table ».

### Ajouté
- `tests/run.php` : 51 tests de la logique pure, exécutables sans PrestaShop (PHP 7.4 à 8.1).

## [1.0.0] - 2026-11-30

### Ajouté
- Barre unique défilante : une diapositive « avis » (étoiles au dixième, note, texte, texte court sur
  mobile, lien) et jusqu'à 4 messages promo en HTML.
- Chevrons, balayage tactile et défilement automatique réglable. Le défilement se met en pause au survol
  et au focus, s'arrête après une action du visiteur et respecte `prefers-reduced-motion`.
- Une couleur de fond par type de diapositive ; couleurs du texte et des étoiles réglables.
- Nettoyage du HTML collé (`aria-hidden`, classes, `data-*`, scripts).
- Reprise du message et de la couleur du module « infobanner » à l'installation.
- Lien vers l'auteur et la documentation dans la page de réglages.
