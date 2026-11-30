# pmtopbar — Barre d'information défilante pour PrestaShop

Module PrestaShop qui remplace la top bar par **une seule barre défilante** : la **note des avis
clients** (étoiles + note + phrase de réassurance) en alternance avec vos **messages promotionnels**,
avec des chevrons de part et d'autre, le balayage tactile et un défilement automatique accessible.

Conçu et développé par **[Lucas Troteseil](https://lucas-troteseil.fr/)** pour la boutique
[Physiomins](https://www.physiomins.com).

| Ordinateur — avis | Ordinateur — message promo |
|---|---|
| ![Barre sur ordinateur, note des avis](docs/screenshots/desktop-avis.png) | ![Barre sur ordinateur, message promo](docs/screenshots/desktop-promo.png) |

| Mobile — avis (texte court) | Mobile — message promo |
|---|---|
| <img src="docs/screenshots/mobile-avis.png" alt="Barre sur mobile, note des avis" width="390"> | <img src="docs/screenshots/mobile-promo.png" alt="Barre sur mobile, message promo" width="390"> |

## Fonctionnalités

- **Diapositive « avis »** : 5 étoiles remplies au dixième près (4,8 → 96 %), note « 4,8/5 », phrase
  de réassurance, **texte court sur mobile** pour tenir sur une ligne, lien facultatif vers la page des avis.
- **Jusqu'à 4 messages promo** en HTML (gras, liens), éditeur du back-office.
- **Une couleur de fond par type** de diapositive (avis / promo) : les deux informations restent distinctes.
- **Chevrons** précédent / suivant, **balayage** au doigt sur mobile.
- **Défilement automatique** réglable (0 = désactivé) : pause au survol et au focus clavier, arrêt
  définitif dès que le visiteur navigue lui-même, coupé si le système demande de réduire les animations.
- **Une ligne, non fixe** au défilement : ne masque ni la navigation ni le bouton d'ajout au panier.
- **Hauteur stable** : les diapositives sont superposées, la barre ne « saute » pas d'un message à l'autre
  (pas de décalage de mise en page).
- **Nettoyage du HTML collé** : `aria-hidden`, classes, `data-*` et scripts sont retirés à l'enregistrement
  (un texte copié depuis une page web ou une interface de chat peut sinon rester invisible aux lecteurs d'écran).
- **Reprise du module « infobanner »** : à l'installation, son message et sa couleur deviennent le message n° 1.

## Compatibilité

| | |
|---|---|
| PrestaShop | 1.7.6 → 8.x (testé sur **8.2.7**) |
| PHP | 7.4 → 8.1 (syntaxe vérifiée sur 7.4 et 8.1) |
| Thème | tout thème appelant le hook `displayBanner` (Classic et dérivés) |
| Dépendances | aucune (JavaScript natif, pas de jQuery ni de slider) |

## Installation

1. Télécharger `pmtopbar-x.y.z.zip` depuis la page [Releases](https://github.com/Lucas-tsl/pmtopbar/releases).
2. Back-office › **Modules › Gestionnaire de modules › Installer un module** › déposer le zip.
3. Si le module **Bannière d'information (infobanner)** est actif, le **désactiver** (sinon deux bandeaux).
4. **Paramètres avancés › Performances › Vider le cache.**

Ou par FTP : copier le dossier `pmtopbar/` dans `modules/`, puis installer depuis le gestionnaire de modules.

## Réglages

Modules › **Barre d'information défilante** › Configurer

| Réglage | Par défaut | Remarque |
|---|---|---|
| Afficher la barre | Oui | |
| Note moyenne | 4,8 | 0 à 5, virgule ou point ; 0 masque les étoiles |
| Texte de réassurance | « Nos clients nous font confiance depuis 1985 » | par langue |
| Texte court (mobile) | « Clients satisfaits depuis 1985 » | affiché sous 768 px ; vide = texte complet |
| Lien des avis | — | `https://…` ou `/chemin` ; **recommandé** (voir SEO) |
| Messages promo 1 à 4 | message d'infobanner | vide = non affiché |
| Défilement automatique | 5 s | 0 à 30 ; 0 = chevrons seulement |
| Fond — avis / Fond — promo | `#DCC7B7` / `#F2E9E2` | |
| Texte et chevrons / Étoiles | `#000000` / `#000000` | gardez un contraste ≥ 3:1 pour les étoiles |

Les valeurs par défaut correspondent à la charte Physiomins ; tout se change dans le back-office.

## Accessibilité

- Carrousel annoncé (`role="region"`, `aria-roledescription`), diapositives numérotées « 1 / 3 ».
- Chevrons = vrais boutons, étiquetés, utilisables au clavier, focus visible.
- Diapositives cachées retirées de la lecture (`aria-hidden` + `visibility: hidden`).
- Note lue « Note moyenne : 4,8 sur 5 » (étoiles décoratives masquées).
- Mouvement : pause au survol / focus, arrêt après action du visiteur, `prefers-reduced-motion` respecté (WCAG 2.2.2).

## SEO et moteurs génératifs (GEO)

- **Tout le texte est rendu côté serveur**, toutes diapositives comprises : lisible par les robots
  d'indexation et les moteurs génératifs, même sans JavaScript.
- **Aucun titre** (`h1`–`h6`) dans la barre : la hiérarchie des titres de la page reste intacte.
- **Pas de décalage de mise en page** (CLS) : hauteur fixée par la diapositive la plus haute, CSS et JS légers
  (≈ 4 Ko + 2 Ko), regroupés par l'option CCC de PrestaShop.
- **Pas de données structurées `AggregateRating` volontairement** : Google n'accepte pas les avis
  « auto-déclarés » d'une entreprise sur ses propres pages (avis sur `Organization` / `LocalBusiness`),
  et une note saisie à la main ne correspond pas forcément aux avis publiés. Ajouter ce balisage exposerait à une
  action manuelle. Les étoiles des fiches produits restent gérées par le module d'avis.
- **Renseignez le lien des avis** : une note « 4,8/5 » reliée à la page qui la justifie est plus crédible
  pour les visiteurs comme pour les moteurs génératifs, qui privilégient les affirmations sourcées.

## Développement

```bash
python3 bin/build.py          # → dist/pmtopbar-<version>.zip (dossier pmtopbar/ prêt à installer)
```

Publier une version :

1. Mettre à jour `$this->version` dans `pmtopbar.php` et `CHANGELOG.md`.
2. Construire le zip, commiter, puis taguer : `git tag -a vX.Y.Z -m "pmtopbar X.Y.Z"`.
3. `git push origin main --tags`
4. `gh release create vX.Y.Z dist/pmtopbar-X.Y.Z.zip --title "pmtopbar X.Y.Z" --notes-file <notes>`

L'adresse de cette documentation est aussi affichée dans la page de réglages du module
(constante `PmTopBar::DOC_URL` dans `pmtopbar.php`) : à mettre à jour si le dépôt change d'adresse.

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

Ajouter un réglage : une ligne dans `PmTopBarSettings::fields()` (installation, désinstallation,
enregistrement et valeurs du formulaire suivent), son libellé dans `PmTopBarSettingsForm::inputs()`,
puis son usage dans `PmTopBarSlidesPresenter` et le gabarit.

## Tests

```bash
php tests/run.php        # validation, nettoyage HTML, import infobanner, diapositives — sans PrestaShop
```

Testé aussi dans une boutique PrestaShop 8.2.7 / PHP 8.1 : installation, désinstallation, reprise
d'infobanner, rendu, et navigateur (Playwright, 390 / 768 / 1366 px : chevrons, clavier, balayage,
défilement automatique, pause au survol, non fixe au défilement).

## Auteur et licence

**Lucas Troteseil** — [lucas-troteseil.fr](https://lucas-troteseil.fr/)

Distribué sous licence [Academic Free License 3.0 (AFL-3.0)](https://opensource.org/licenses/AFL-3.0),
la licence habituelle des modules PrestaShop. Voir [LICENSE](LICENSE).
