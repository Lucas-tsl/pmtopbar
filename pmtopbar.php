<?php
/**
 * Physiomins — Barre d'information défilante (top bar)
 *
 * Une seule barre en haut du site qui alterne :
 *  - la note des avis clients (étoiles + note + texte de réassurance),
 *  - jusqu'à 4 messages promotionnels (HTML saisi dans le back-office).
 * Chevrons de part et d'autre, défilement automatique (pause au survol / focus,
 * arrêt définitif dès que le visiteur navigue lui-même), balayage tactile.
 * Non fixe au défilement. Compatible PrestaShop 1.7.6 → 8.x.
 *
 * Remplace l'affichage du module « infobanner » (Mink / Prestaddons), qui n'est pas modifié :
 * à l'installation, son message et sa couleur de fond sont repris comme message n° 1.
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 * @link      https://github.com/Lucas-tsl/pmtopbar Documentation
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class PmTopBar extends Module
{
    const MAX_MESSAGES = 4;

    /** Documentation publique du module (à mettre à jour si le dépôt change d'adresse) */
    const DOC_URL = 'https://github.com/Lucas-tsl/pmtopbar#readme';
    const AUTHOR_URL = 'https://lucas-troteseil.fr/';

    /** Clés simples (une valeur pour toutes les langues) et leurs valeurs par défaut */
    const DEFAULTS = [
        'PMTOPBAR_ACTIVE' => 1,
        'PMTOPBAR_RATING' => '4.8',
        'PMTOPBAR_RATING_LINK' => '',
        'PMTOPBAR_INTERVAL' => 5,
        'PMTOPBAR_BG_RATING' => '#DCC7B7',
        'PMTOPBAR_BG_PROMO' => '#F2E9E2',
        'PMTOPBAR_COLOR_TEXT' => '#000000',
        'PMTOPBAR_COLOR_STARS' => '#000000',
    ];

    const COLOR_KEYS = ['PMTOPBAR_BG_RATING', 'PMTOPBAR_BG_PROMO', 'PMTOPBAR_COLOR_TEXT', 'PMTOPBAR_COLOR_STARS'];

    public function __construct()
    {
        $this->name = 'pmtopbar';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Lucas Troteseil';
        $this->author_uri = self::AUTHOR_URL;
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Barre d\'information défilante');
        $this->description = $this->l('Bandeau en haut du site : note des avis clients et messages promotionnels, avec chevrons et défilement automatique.');
        $this->confirmUninstall = $this->l('Supprimer la barre et ses réglages ?');
    }

    /* ------------------------------------------------------------------ installation */

    public function install()
    {
        if (!parent::install()
            || !$this->registerHook('displayHeader')
            || !$this->registerHook('displayBanner')) {
            return false;
        }

        foreach (self::DEFAULTS as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        // Reprise du message et de la couleur de la bannière infobanner, si elle existe
        $imported = $this->readInfobannerTexts();
        $bg = Configuration::get('ib_banner_bg_color');
        if ($bg && preg_match('/^#[0-9a-f]{6}$/i', $bg)) {
            Configuration::updateValue('PMTOPBAR_BG_PROMO', strtoupper($bg));
        }

        $ratingText = [];
        $ratingTextShort = [];
        $messages = array_fill(1, self::MAX_MESSAGES, []);
        foreach (Language::getLanguages(false) as $lang) {
            $id = (int) $lang['id_lang'];
            $ratingText[$id] = 'Nos clients nous font confiance depuis 1985';
            $ratingTextShort[$id] = 'Clients satisfaits depuis 1985';
            $messages[1][$id] = isset($imported[$id]) ? $imported[$id] : '';
            for ($i = 2; $i <= self::MAX_MESSAGES; ++$i) {
                $messages[$i][$id] = '';
            }
        }
        Configuration::updateValue('PMTOPBAR_RATING_TEXT', $ratingText);
        Configuration::updateValue('PMTOPBAR_RATING_TEXT_SHORT', $ratingTextShort);
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            Configuration::updateValue('PMTOPBAR_MSG_' . $i, $messages[$i], true);
        }

        return true;
    }

    public function uninstall()
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('PMTOPBAR_RATING_TEXT');
        Configuration::deleteByName('PMTOPBAR_RATING_TEXT_SHORT');
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            Configuration::deleteByName('PMTOPBAR_MSG_' . $i);
        }

        return parent::uninstall();
    }

    /**
     * Textes de infobanner : rawurlencode(serialize([id_lang => html])) dans « ib_banner_text ».
     *
     * @return array<int, string>
     */
    protected function readInfobannerTexts()
    {
        $raw = Configuration::get('ib_banner_text');
        if (!$raw) {
            return [];
        }
        $texts = @unserialize(rawurldecode($raw), ['allowed_classes' => false]);
        if (!is_array($texts)) {
            return [];
        }
        $out = [];
        foreach ($texts as $id => $html) {
            $out[(int) $id] = self::cleanHtml($html);
        }

        return $out;
    }

    /**
     * Nettoie le HTML collé depuis une page web ou une interface de chat :
     * supprime aria-hidden (qui masquait le message aux lecteurs d'écran), classes, data-*,
     * scripts et éléments vides. Le texte, le gras, les liens et les styles en ligne restent.
     */
    public static function cleanHtml($html)
    {
        $html = (string) $html;
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
        $html = preg_replace('/\s(?:aria-hidden|class|dir|role|data-[a-z0-9_-]+|aria-(?:label|describedby|busy))="[^"]*"/i', '', $html);
        for ($n = 0; $n < 3; ++$n) {
            $html = preg_replace('#<(div|p|span|strong|em|b|i)\b[^>]*>(?:\s|&nbsp;)*</\1>#i', '', $html);
        }

        return trim($html);
    }

    /* ------------------------------------------------------------------ front office */

    public function hookDisplayHeader($params)
    {
        if (!Configuration::get('PMTOPBAR_ACTIVE')) {
            return;
        }
        $this->context->controller->registerStylesheet(
            'module-pmtopbar',
            'modules/' . $this->name . '/views/css/pmtopbar.css',
            ['media' => 'all', 'priority' => 150]
        );
        $this->context->controller->registerJavascript(
            'module-pmtopbar',
            'modules/' . $this->name . '/views/js/pmtopbar.js',
            ['position' => 'bottom', 'priority' => 150]
        );
    }

    public function hookDisplayBanner($params)
    {
        if (!Configuration::get('PMTOPBAR_ACTIVE')) {
            return '';
        }

        $idLang = (int) $this->context->language->id;
        $rating = max(0, min(5, (float) Configuration::get('PMTOPBAR_RATING')));
        $text = (string) Configuration::get('PMTOPBAR_RATING_TEXT', $idLang);
        $textShort = (string) Configuration::get('PMTOPBAR_RATING_TEXT_SHORT', $idLang);

        $slides = [];
        if ($rating > 0 || $text !== '') {
            $slides[] = [
                'type' => 'rating',
                'bg' => Configuration::get('PMTOPBAR_BG_RATING'),
                'text' => $text,
                'text_short' => $textShort,
            ];
        }
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            $html = (string) Configuration::get('PMTOPBAR_MSG_' . $i, $idLang);
            if (trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')) !== '') {
                $slides[] = [
                    'type' => 'promo',
                    'bg' => Configuration::get('PMTOPBAR_BG_PROMO'),
                    'html' => $html,
                ];
            }
        }
        if (!$slides) {
            return '';
        }

        $this->context->smarty->assign('pmtb', [
            'slides' => $slides,
            'rating' => $rating,
            'rating_display' => str_replace('.', ',', sprintf('%.1f', $rating)),
            'rating_percent' => round($rating / 5 * 100, 1),
            'link' => (string) Configuration::get('PMTOPBAR_RATING_LINK'),
            'interval' => (int) Configuration::get('PMTOPBAR_INTERVAL'),
            'color_text' => Configuration::get('PMTOPBAR_COLOR_TEXT'),
            'color_stars' => Configuration::get('PMTOPBAR_COLOR_STARS'),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/topbar.tpl');
    }

    /* ------------------------------------------------------------------ back office */

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitPmTopBar')) {
            $output .= $this->postProcess();
        }

        return $output . $this->renderForm();
    }

    protected function postProcess()
    {
        $errors = [];

        $rating = str_replace(',', '.', trim((string) Tools::getValue('PMTOPBAR_RATING')));
        if ($rating !== '' && (!is_numeric($rating) || (float) $rating < 0 || (float) $rating > 5)) {
            $errors[] = $this->l('La note doit être un nombre entre 0 et 5 (ex. 4,8).');
        }

        $interval = trim((string) Tools::getValue('PMTOPBAR_INTERVAL'));
        if (!ctype_digit($interval) || (int) $interval > 30) {
            $errors[] = $this->l('Le délai de défilement doit être un nombre entier entre 0 et 30 secondes.');
        }

        $link = trim((string) Tools::getValue('PMTOPBAR_RATING_LINK'));
        if ($link !== '' && !Validate::isAbsoluteUrl($link) && strpos($link, '/') !== 0) {
            $errors[] = $this->l('Le lien doit être une adresse complète (https://…) ou commencer par « / ».');
        }

        foreach (self::COLOR_KEYS as $key) {
            if (!preg_match('/^#[0-9a-f]{6}$/i', (string) Tools::getValue($key))) {
                $errors[] = sprintf($this->l('Couleur invalide pour « %s » : format attendu #RRGGBB.'), $key);
            }
        }

        if ($errors) {
            return $this->displayError(implode('<br>', $errors));
        }

        Configuration::updateValue('PMTOPBAR_ACTIVE', (int) Tools::getValue('PMTOPBAR_ACTIVE'));
        Configuration::updateValue('PMTOPBAR_RATING', $rating === '' ? '0' : (string) round((float) $rating, 1));
        Configuration::updateValue('PMTOPBAR_INTERVAL', (int) $interval);
        Configuration::updateValue('PMTOPBAR_RATING_LINK', $link);
        foreach (self::COLOR_KEYS as $key) {
            Configuration::updateValue($key, strtoupper((string) Tools::getValue($key)));
        }

        $text = [];
        $textShort = [];
        $messages = array_fill(1, self::MAX_MESSAGES, []);
        foreach (Language::getLanguages(false) as $lang) {
            $id = (int) $lang['id_lang'];
            $text[$id] = trim(strip_tags((string) Tools::getValue('PMTOPBAR_RATING_TEXT_' . $id)));
            $textShort[$id] = trim(strip_tags((string) Tools::getValue('PMTOPBAR_RATING_TEXT_SHORT_' . $id)));
            for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
                $messages[$i][$id] = self::cleanHtml(Tools::getValue('PMTOPBAR_MSG_' . $i . '_' . $id));
            }
        }
        Configuration::updateValue('PMTOPBAR_RATING_TEXT', $text);
        Configuration::updateValue('PMTOPBAR_RATING_TEXT_SHORT', $textShort);
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            Configuration::updateValue('PMTOPBAR_MSG_' . $i, $messages[$i], true);
        }

        return $this->displayConfirmation($this->l('Réglages enregistrés. Videz le cache si la barre ne change pas.'));
    }

    protected function renderForm()
    {
        $inputs = [
            [
                'type' => 'switch',
                'label' => $this->l('Afficher la barre'),
                'name' => 'PMTOPBAR_ACTIVE',
                'is_bool' => true,
                'values' => [
                    ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Oui')],
                    ['id' => 'active_off', 'value' => 0, 'label' => $this->l('Non')],
                ],
                'desc' => $this->l('Pensez à désactiver le module « Bannière d\'information » (infobanner) pour ne pas afficher deux bandeaux.'),
            ],
            [
                'type' => 'text',
                'label' => $this->l('Note moyenne'),
                'name' => 'PMTOPBAR_RATING',
                'class' => 'fixed-width-sm',
                'suffix' => '/ 5',
                'desc' => $this->l('Ex. 4,8. Mettre 0 pour masquer les étoiles.'),
            ],
            [
                'type' => 'text',
                'label' => $this->l('Texte de réassurance'),
                'name' => 'PMTOPBAR_RATING_TEXT',
                'lang' => true,
                'desc' => $this->l('Ex. « Nos clients nous font confiance depuis 1985 ».'),
            ],
            [
                'type' => 'text',
                'label' => $this->l('Texte court (mobile)'),
                'name' => 'PMTOPBAR_RATING_TEXT_SHORT',
                'lang' => true,
                'desc' => $this->l('Affiché sous 768 px pour tenir sur une ligne. Laisser vide pour garder le texte complet.'),
            ],
            [
                'type' => 'text',
                'label' => $this->l('Lien des avis (facultatif)'),
                'name' => 'PMTOPBAR_RATING_LINK',
                'desc' => $this->l('Page des avis clients : https://… ou /chemin. Vide = pas de lien.'),
            ],
        ];
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            $inputs[] = [
                'type' => 'textarea',
                'label' => sprintf($this->l('Message promo n° %d'), $i),
                'name' => 'PMTOPBAR_MSG_' . $i,
                'lang' => true,
                'autoload_rte' => true,
                'rows' => 2,
                'desc' => $i === 1
                    ? $this->l('Une ligne courte. Collez en texte brut (Ctrl+Maj+V) ; classes et aria-hidden sont retirés à l\'enregistrement.')
                    : $this->l('Laisser vide pour ne pas l\'afficher.'),
            ];
        }
        $inputs = array_merge($inputs, [
            [
                'type' => 'text',
                'label' => $this->l('Défilement automatique'),
                'name' => 'PMTOPBAR_INTERVAL',
                'class' => 'fixed-width-sm',
                'suffix' => $this->l('secondes'),
                'desc' => $this->l('0 = pas de défilement automatique (chevrons uniquement). Recommandé : 5 à 7.'),
            ],
            ['type' => 'color', 'label' => $this->l('Fond — avis'), 'name' => 'PMTOPBAR_BG_RATING'],
            ['type' => 'color', 'label' => $this->l('Fond — messages promo'), 'name' => 'PMTOPBAR_BG_PROMO'],
            ['type' => 'color', 'label' => $this->l('Couleur du texte et des chevrons'), 'name' => 'PMTOPBAR_COLOR_TEXT'],
            [
                'type' => 'color',
                'label' => $this->l('Couleur des étoiles'),
                'name' => 'PMTOPBAR_COLOR_STARS',
                'desc' => $this->l('Gardez un contraste suffisant avec le fond « avis » (au moins 3:1).'),
            ],
        ]);

        $form = [
            'form' => [
                'legend' => ['title' => $this->displayName . ' — v' . $this->version, 'icon' => 'icon-cogs'],
                'description' => sprintf(
                    $this->l('Module créé par %1$s · %2$s'),
                    '<a href="' . self::AUTHOR_URL . '" target="_blank" rel="noopener">Lucas Troteseil</a>',
                    '<a href="' . self::DOC_URL . '" target="_blank" rel="noopener">' . $this->l('Documentation') . '</a>'
                ),
                'input' => $inputs,
                'submit' => ['title' => $this->l('Enregistrer')],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->submit_action = 'submitPmTopBar';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getConfigFieldsValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    protected function getConfigFieldsValues()
    {
        $values = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $values[$key] = Tools::getValue($key, Configuration::get($key));
        }
        $langKeys = ['PMTOPBAR_RATING_TEXT', 'PMTOPBAR_RATING_TEXT_SHORT'];
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            $langKeys[] = 'PMTOPBAR_MSG_' . $i;
        }
        foreach ($langKeys as $key) {
            foreach (Language::getLanguages(false) as $lang) {
                $id = (int) $lang['id_lang'];
                $values[$key][$id] = Tools::getValue($key . '_' . $id, Configuration::get($key, $id));
            }
        }
        $values['PMTOPBAR_RATING'] = str_replace('.', ',', (string) $values['PMTOPBAR_RATING']);

        return $values;
    }
}
