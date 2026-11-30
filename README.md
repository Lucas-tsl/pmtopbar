# pmtopbar : barre d'information défilante pour PrestaShop

Module PrestaShop qui remplace la top bar par une seule barre défilante. La note des avis clients
(étoiles, note et phrase de réassurance) y alterne avec vos messages promotionnels. On passe d'une
diapositive à l'autre avec les chevrons, d'un balayage au doigt, ou on laisse le défilement automatique.

Conçu et développé par [Lucas Troteseil](https://lucas-troteseil.fr/) pour la boutique
[Physiomins](https://www.physiomins.com).

| Ordinateur, avis | Ordinateur, message promo |
|---|---|
| ![Barre sur ordinateur, note des avis](docs/screenshots/desktop-avis.png) | ![Barre sur ordinateur, message promo](docs/screenshots/desktop-promo.png) |

| Mobile, avis (texte court) | Mobile, message promo |
|---|---|
| <img src="docs/screenshots/mobile-avis.png" alt="Barre sur mobile, note des avis" width="390"> | <img src="docs/screenshots/mobile-promo.png" alt="Barre sur mobile, message promo" width="390"> |

## Fonctionnalités

- Diapositive « avis » : 5 étoiles remplies au dixième près (une note de 4,8 remplit 96 %), la note
  « 4,8/5 », une phrase de réassurance et un lien facultatif vers la page des avis. Sur mobile, un texte
  plus court permet de tenir sur une ligne.
- Jusqu'à 4 messages promo en HTML (gras, liens), saisis dans l'éditeur du back-office.
- Une couleur de fond pour les avis et une autre pour les promos, pour que le visiteur distingue les deux.
- Chevrons précédent et suivant, balayage au doigt sur mobile.
- Défilement automatique réglable (0 le désactive). Il se met en pause au survol et au focus clavier,
  s'arrête pour de bon dès que le visiteur navigue lui-même, et ne démarre pas si le système demande
  de réduire les animations.
- La barre tient sur une ligne et ne reste pas fixée en haut de l'écran : elle ne masque ni la navigation
  ni le bouton d'ajout au panier.
- Les diapositives sont superposées, donc la hauteur ne change pas d'un message à l'autre et la page ne
  se décale pas.
- À l'enregistrement, le module retire du HTML collé les `aria-hidden`, les classes, les `data-*` et les
  scripts. Un texte copié depuis une page web ou une interface de chat peut sinon rester invisible aux
  lecteurs d'écran.
- À l'installation, le message et la couleur du module « infobanner » deviennent le message n° 1.

## Compatibilité

| | |
|---|---|
| PrestaShop | 1.7.6 à 8.x (testé sur 8.2.7) |
| PHP | 7.4 à 8.1 (syntaxe vérifiée sur 7.4 et 8.1) |
| Thème | tout thème qui appelle le hook `displayBanner` (Classic et dérivés) |
| Dépendances | aucune : JavaScript natif, sans jQuery ni bibliothèque de carrousel |

## Installation

1. Télécharger `pmtopbar-x.y.z.zip` depuis la page [Releases](https://github.com/Lucas-tsl/pmtopbar/releases).
2. Dans le back-office : Modules › Gestionnaire de modules › Installer un module, puis déposer le zip.
3. Si le module Bannière d'information (infobanner) est actif, le désactiver, sinon deux bandeaux s'affichent.
4. Paramètres avancés › Performances › Vider le cache.

Par FTP, on peut aussi copier le dossier `pmtopbar/` dans `modules/`, puis installer le module depuis le
gestionnaire de modules.

## Réglages

Modules › Barre d'information défilante › Configurer

| Réglage | Par défaut | Remarque |
|---|---|---|
| Afficher la barre | Oui | |
| Note moyenne | 4,8 | de 0 à 5, avec une virgule ou un point ; 0 masque les étoiles |
| Texte de réassurance | « Nos clients nous font confiance depuis 1985 » | par langue |
| Texte court (mobile) | « Clients satisfaits depuis 1985 » | affiché sous 768 px ; laissé vide, le texte complet s'affiche |
| Lien des avis | aucun | `https://…` ou `/chemin` ; recommandé (voir la partie SEO) |
| Messages promo 1 à 4 | message d'infobanner | un message vide n'est pas affiché |
| Défilement automatique | 5 s | de 0 à 30 ; à 0, seuls les chevrons font défiler |
| Fond des avis, fond des promos | `#DCC7B7`, `#F2E9E2` | |
| Texte et chevrons, étoiles | `#000000`, `#000000` | gardez un contraste d'au moins 3:1 pour les étoiles |

Les valeurs par défaut suivent la charte Physiomins. Tout se modifie dans le back-office.

## Accessibilité

- La barre est déclarée comme carrousel (`role="region"`, `aria-roledescription`) et chaque diapositive
  est numérotée (« 1 / 3 »).
- Les chevrons sont de vrais boutons, avec une étiquette, utilisables au clavier et avec un focus visible.
- Les diapositives cachées sont retirées de la lecture (`aria-hidden` et `visibility: hidden`).
- Les étoiles sont décoratives et masquées. Le lecteur d'écran lit « Note moyenne : 4,8 sur 5 ».
- Le défilement se met en pause au survol et au focus, s'arrête après une action du visiteur et respecte
  `prefers-reduced-motion` (critère WCAG 2.2.2).

## SEO et moteurs génératifs (GEO)

- Tout le texte, y compris celui des diapositives cachées, est rendu côté serveur. Les robots d'indexation
  et les moteurs génératifs le lisent, même sans JavaScript.
- La barre ne contient aucun titre (`h1` à `h6`), pour ne pas perturber la hiérarchie des titres de la page.
- La hauteur est fixée par la diapositive la plus haute, donc la barre ne provoque pas de décalage de mise
  en page (CLS). Le CSS pèse environ 4 Ko et le JS environ 3 Ko ; l'option CCC de PrestaShop les regroupe
  avec ceux du thème.
- Le module n'ajoute pas de données structurées `AggregateRating`, et c'est voulu. Google n'accepte pas les
  avis qu'une entreprise publie sur elle-même (avis sur `Organization` ou `LocalBusiness`), et une note
  saisie à la main peut ne pas correspondre aux avis publiés. Ce balisage exposerait la boutique à une
  action manuelle. Les étoiles des fiches produits restent l'affaire du module d'avis.
- Renseignez le lien des avis : le visiteur, comme un moteur génératif, peut alors vérifier d'où vient
  la note « 4,8/5 ».

## Développement

```bash
python3 bin/build.py          # → dist/pmtopbar-<version>.zip (dossier pmtopbar/ prêt à installer)
```

Pour publier une version :

1. Mettre à jour `$this->version` dans `pmtopbar.php`, ainsi que `CHANGELOG.md`.
2. Construire le zip, commiter, puis taguer : `git tag -a vX.Y.Z -m "pmtopbar X.Y.Z"`.
3. `git push origin main --tags`
4. `gh release create vX.Y.Z dist/pmtopbar-X.Y.Z.zip --title "pmtopbar X.Y.Z" --notes-file <notes>`

La page de réglages du module affiche aussi l'adresse de cette documentation (constante
`PmTopBar::DOC_URL` dans `pmtopbar.php`). Si le dépôt change d'adresse, il faut la mettre à jour.

## Structure

```
pmtopbar.php                              point d'entrée : installation, hooks displayHeader / displayBanner
classes/PmTopBarSettings.php              schéma unique des réglages (type, défaut, multilingue) + lecture / écriture
classes/PmTopBarValidator.php             validation et normalisation d'une saisie selon son type (pur)
classes/PmTopBarHtmlCleaner.php           nettoyage du HTML collé, détection d'un message vide (pur)
classes/PmTopBarInfobannerImport.php      reprise du message et de la couleur du module infobanner
classes/PmTopBarSlidesPresenter.php       réglages → variables du gabarit (pur)
classes/PmTopBarSettingsForm.php          page de réglages du back-office (HelperForm)
views/templates/hook/topbar.tpl           gabarit de la barre
views/css/pmtopbar.css                    styles (une ligne, mobile, réduction des animations)
views/js/pmtopbar.js                      chevrons, balayage, défilement automatique
tests/run.php                             tests de la logique pure, sans PrestaShop
bin/build.py                              construction du zip de release
docs/screenshots/                         captures de la documentation
```

Pour ajouter un réglage, il suffit d'une ligne dans `PmTopBarSettings::fields()` : l'installation, la
désinstallation, l'enregistrement et les valeurs du formulaire en découlent. Il reste à écrire son libellé
dans `PmTopBarSettingsForm::inputs()`, puis à l'utiliser dans `PmTopBarSlidesPresenter` et le gabarit.

## Tests

```bash
php tests/run.php        # validation, nettoyage HTML, import infobanner, diapositives — sans PrestaShop
```

Le module a aussi été testé dans une boutique PrestaShop 8.2.7 sous PHP 8.1 : installation,
désinstallation, reprise d'infobanner et rendu. Dans le navigateur, Playwright a vérifié à 390, 768 et
1366 px les chevrons, le clavier, le balayage, le défilement automatique, la pause au survol et le fait
que la barre ne reste pas fixée en haut.

## Auteur et licence

Lucas Troteseil, [lucas-troteseil.fr](https://lucas-troteseil.fr/)

Distribué sous licence [Academic Free License 3.0 (AFL-3.0)](https://opensource.org/licenses/AFL-3.0),
la licence habituelle des modules PrestaShop. Voir [LICENSE](LICENSE).
