<?php
/**
 * Physiomins — Barre d'information défilante (top bar)
 *
 * Une seule barre en haut du site qui alterne la note des avis clients (étoiles + note + texte)
 * et jusqu'à 4 messages promotionnels. Chevrons, balayage tactile, défilement automatique
 * accessible ; non fixe au défilement. Compatible PrestaShop 1.7.6 → 8.x.
 *
 * Le module « infobanner » (Mink / Prestaddons) n'est pas modifié : à l'installation,
 * son message et sa couleur de fond sont repris comme message promo n° 1.
 *
 * Organisation : classes/ (réglages, validation, nettoyage HTML, import, diapositives, formulaire).
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 * @link      https://github.com/Lucas-tsl/pmtopbar Documentation
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

foreach (['Settings', 'Validator', 'HtmlCleaner', 'InfobannerImport', 'SlidesPresenter', 'SettingsForm'] as $pmtbClass) {
    require_once __DIR__ . '/classes/PmTopBar' . $pmtbClass . '.php';
}

class PmTopBar extends Module
{
    /** Documentation publique du module (à mettre à jour si le dépôt change d'adresse) */
    const DOC_URL = 'https://github.com/Lucas-tsl/pmtopbar#readme';
    const AUTHOR_URL = 'https://lucas-troteseil.fr/';

    public function __construct()
    {
        $this->name = 'pmtopbar';
        $this->tab = 'front_office_features';
        $this->version = '1.0.2';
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

    public function install()
    {
        return parent::install()
            && $this->registerHook(['displayHeader', 'displayBanner'])
            && PmTopBarSettings::installDefaults(PmTopBarInfobannerImport::overrides());
    }

    public function uninstall()
    {
        return PmTopBarSettings::deleteAll() && parent::uninstall();
    }

    public function getContent()
    {
        return (new PmTopBarSettingsForm($this, $this->table, $this->identifier))->render();
    }

    public function hookDisplayHeader($params)
    {
        if (!Configuration::get('PMTOPBAR_ACTIVE')) {
            return;
        }
        $path = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('module-pmtopbar', $path . 'css/pmtopbar.css', ['media' => 'all', 'priority' => 150]);
        $this->context->controller->registerJavascript('module-pmtopbar', $path . 'js/pmtopbar.js', ['position' => 'bottom', 'priority' => 150]);
    }

    public function hookDisplayBanner($params)
    {
        if (!Configuration::get('PMTOPBAR_ACTIVE')) {
            return '';
        }
        $vars = PmTopBarSlidesPresenter::present(PmTopBarSettings::forLang($this->context->language->id));
        if ($vars === null) {
            return '';
        }
        $this->context->smarty->assign('pmtb', $vars);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/topbar.tpl');
    }
}
