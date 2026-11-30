<?php
/**
 * Tests de la logique pure du module (sans PrestaShop) : php tests/run.php
 * Code de sortie 0 si tout passe, 1 sinon.
 */
define('_PS_VERSION_', 'tests');
foreach (['Settings', 'Validator', 'HtmlCleaner', 'InfobannerImport', 'SlidesPresenter'] as $c) {
    require __DIR__ . '/../classes/PmTopBar' . $c . '.php';
}

$failures = 0;
function check($label, $actual, $expected)
{
    global $failures;
    $ok = $actual === $expected;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'OK    ' : 'ÉCHEC ') . $label . ($ok ? '' : ' → obtenu ' . var_export($actual, true) . ', attendu ' . var_export($expected, true)) . PHP_EOL;
}

// --- Validation
check('note 4,8 → "4.8"', PmTopBarValidator::check('rating', ' 4,8 '), ['4.8', null]);
check('note 4.75 arrondie → "4.8"', PmTopBarValidator::check('rating', '4.75'), ['4.8', null]);
check('note vide → "0"', PmTopBarValidator::check('rating', ''), ['0', null]);
check('note 7 refusée', PmTopBarValidator::check('rating', '7'), [null, 'rating']);
check('note -1 refusée', PmTopBarValidator::check('rating', '-1'), [null, 'rating']);
check('note « abc » refusée', PmTopBarValidator::check('rating', 'abc'), [null, 'rating']);
check('délai 5 → 5', PmTopBarValidator::check('int', '5'), [5, null]);
check('délai 0 → 0', PmTopBarValidator::check('int', '0'), [0, null]);
check('délai 31 refusé', PmTopBarValidator::check('int', '31'), [null, 'int']);
check('délai 2.5 refusé', PmTopBarValidator::check('int', '2.5'), [null, 'int']);
check('lien vide accepté', PmTopBarValidator::check('url', ''), ['', null]);
check('lien /avis accepté', PmTopBarValidator::check('url', '/avis'), ['/avis', null]);
check('lien https accepté', PmTopBarValidator::check('url', 'https://exemple.fr/avis'), ['https://exemple.fr/avis', null]);
check('lien « avis » refusé', PmTopBarValidator::check('url', 'avis'), [null, 'url']);
check('couleur mise en majuscules', PmTopBarValidator::check('color', '#dcc7b7'), ['#DCC7B7', null]);
check('couleur #fff refusée', PmTopBarValidator::check('color', '#fff'), [null, 'color']);
check('couleur sans # refusée', PmTopBarValidator::check('color', 'DCC7B7'), [null, 'color']);
check('interrupteur "0" → 0', PmTopBarValidator::check('bool', '0'), [0, null]);
check('interrupteur "1" → 1', PmTopBarValidator::check('bool', '1'), [1, null]);
check('texte : balises retirées', PmTopBarValidator::check('text', ' <b>Depuis</b> 1985 '), ['Depuis 1985', null]);

// --- Nettoyage du HTML collé
$pasted = '<div aria-hidden="true" class="pointer-events-none -mt-px" style="text-align: center;">BLACK FRIDAY <strong>PHS30</strong></div>'
    . '<div aria-hidden="true" style="height: 0px;"></div><p class="font-claude-response-body" dir="ltr"></p><script>alert(1)</script>';
check('HTML collé nettoyé', PmTopBarHtmlCleaner::clean($pasted), '<div style="text-align: center;">BLACK FRIDAY <strong>PHS30</strong></div>');
check('éléments vides imbriqués supprimés', PmTopBarHtmlCleaner::clean('<p><span><strong> </strong></span></p>Texte'), 'Texte');
check('lien conservé', PmTopBarHtmlCleaner::clean('<a href="/promo" data-x="1">Promo</a>'), '<a href="/promo">Promo</a>');
check('hasText : &nbsp; seul = vide', PmTopBarHtmlCleaner::hasText('<p>&nbsp;</p>'), false);
check('hasText : espace insécable brute = vide', PmTopBarHtmlCleaner::hasText("<p>\xC2\xA0 </p>"), false);
check('hasText : texte', PmTopBarHtmlCleaner::hasText('<p>-30 %</p>'), true);
check('hasText : accents conservés (à = C3 A0)', PmTopBarHtmlCleaner::hasText('<p>à</p>'), true);
check('nettoyage : espace insécable brute = élément vide', PmTopBarHtmlCleaner::clean("<p>\xC2\xA0</p>Promo"), 'Promo');
check('nettoyage : « à » non confondu avec une espace', PmTopBarHtmlCleaner::clean('<p>à</p>'), '<p>à</p>');

// --- Import infobanner
$raw = rawurlencode(serialize([1 => '<p class="x">Livraison offerte</p>', 2 => 'Free shipping']));
check('décodage infobanner', PmTopBarInfobannerImport::decode($raw), [1 => '<p>Livraison offerte</p>', 2 => 'Free shipping']);
check('décodage vide', PmTopBarInfobannerImport::decode(''), []);
check('décodage illisible', PmTopBarInfobannerImport::decode('%%pas-serialise'), []);
check('objets refusés (allowed_classes=false)', is_object(@unserialize(serialize(new ArrayObject()), ['allowed_classes' => false])) && !(@unserialize(serialize(new ArrayObject()), ['allowed_classes' => false]) instanceof ArrayObject), true);

// --- Diapositives
$s = [
    'RATING' => '4.8', 'RATING_TEXT' => 'Nos clients nous font confiance depuis 1985', 'RATING_TEXT_SHORT' => 'Depuis 1985',
    'RATING_LINK' => '', 'INTERVAL' => '5', 'BG_RATING' => '#DCC7B7', 'BG_PROMO' => '#F2E6DD',
    'COLOR_TEXT' => '#000000', 'COLOR_STARS' => '#000000',
    'MSG_1' => '<div>BLACK FRIDAY</div>', 'MSG_2' => '', 'MSG_3' => '<p>&nbsp;</p>', 'MSG_4' => 'Livraison offerte',
];
$v = PmTopBarSlidesPresenter::present($s);
check('3 diapositives (messages vides ignorés)', count($v['slides']), 3);
check('ordre : avis, promo, promo', array_column($v['slides'], 'type'), ['rating', 'promo', 'promo']);
check('note affichée 4,8', $v['rating_display'], '4,8');
check('remplissage étoiles 96 %', $v['rating_percent'], 96.0);
check('délai en entier', $v['interval'], 5);
check('fond par type', array_column($v['slides'], 'bg'), ['#DCC7B7', '#F2E6DD', '#F2E6DD']);
check('note 0 + texte vide → pas de diapo avis', array_column(PmTopBarSlidesPresenter::present(['RATING' => '0', 'RATING_TEXT' => ''] + $s)['slides'], 'type'), ['promo', 'promo']);
check('note bornée à 5', PmTopBarSlidesPresenter::present(['RATING' => '9'] + $s)['rating_percent'], 100.0);
check('rien à afficher → null', PmTopBarSlidesPresenter::present(['RATING' => '0', 'RATING_TEXT' => '', 'MSG_1' => '', 'MSG_4' => ''] + $s), null);

// --- Schéma des réglages
$f = PmTopBarSettings::fields();
check('14 réglages', count($f), 14);
check('clés multilingues', array_keys(array_filter($f, function ($d) { return !empty($d[2]); })), ['RATING_TEXT', 'RATING_TEXT_SHORT', 'MSG_1', 'MSG_2', 'MSG_3', 'MSG_4']);

// --- Accès au module depuis les classes : seulement ses membres publics (PS 1.7 et 8)
$public = ['displayName', 'version', 'name', 'tab', 'l', 'displayError', 'displayConfirmation'];
foreach (glob(__DIR__ . '/../classes/*.php') as $file) {
    preg_match_all('/\$this->module->([a-zA-Z_]+)/', file_get_contents($file), $m);
    check('membres publics seulement dans ' . basename($file), array_values(array_diff(array_unique($m[1]), $public)), []);
}

echo PHP_EOL . ($failures ? "$failures échec(s)" : 'Tous les tests passent') . PHP_EOL;
exit($failures ? 1 : 0);
