<?php
/**
 * Page de réglages du back-office : définition des champs (HelperForm) et enregistrement.
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class PmTopBarSettingsForm
{
    const SUBMIT = 'submitPmTopBar';

    /** @var PmTopBar */
    private $module;

    /** @var string Module::$table et Module::$identifier sont protégées : le module les transmet */
    private $table;
    private $identifier;

    public function __construct(PmTopBar $module, $table, $identifier)
    {
        $this->module = $module;
        $this->table = $table;
        $this->identifier = $identifier;
    }

    /** Traite l'envoi du formulaire et affiche la page. */
    public function render()
    {
        $message = Tools::isSubmit(self::SUBMIT) ? $this->process() : '';

        return $message . $this->helper()->generateForm([$this->form()]) . $this->credit();
    }

    /** Mention de l'auteur et lien vers la documentation, discrets, sous le formulaire. */
    private function credit()
    {
        $link = '<a href="%s" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline">%s</a>';

        return '<p class="text-muted small text-center" style="margin-top:8px;opacity:.8">' . sprintf(
            $this->l('Module créé par %1$s · %2$s'),
            sprintf($link, PmTopBar::AUTHOR_URL, 'Lucas Troteseil'),
            sprintf($link, PmTopBar::DOC_URL, $this->l('Documentation'))
        ) . '</p>';
    }

    private function process()
    {
        $values = [];
        $errors = [];
        foreach (PmTopBarSettings::fields() as $name => $def) {
            $key = PmTopBarSettings::PREFIX . $name;
            $ids = empty($def[2]) ? [null] : PmTopBarSettings::langIds();
            foreach ($ids as $id) {
                list($value, $error) = PmTopBarValidator::check($def[0], Tools::getValue($id === null ? $key : $key . '_' . $id));
                if ($error !== null) {
                    $errors[$error . $name] = $this->errorMessage($error, $name);
                } elseif ($id === null) {
                    $values[$name] = $value;
                } else {
                    $values[$name][$id] = $value;
                }
            }
        }
        if ($errors) {
            return $this->module->displayError(implode('<br>', $errors));
        }
        PmTopBarSettings::save($values);

        return $this->module->displayConfirmation($this->l('Réglages enregistrés. Videz le cache si la barre ne change pas.'));
    }

    private function errorMessage($code, $name)
    {
        $messages = [
            'rating' => $this->l('La note doit être un nombre entre 0 et 5 (ex. 4,8).'),
            'int' => $this->l('Le délai de défilement doit être un nombre entier entre 0 et 30 secondes.'),
            'url' => $this->l('Le lien doit être une adresse complète (https://…) ou commencer par « / ».'),
            'color' => sprintf($this->l('Couleur invalide pour « %s » : format attendu #RRGGBB.'), $this->label($name)),
        ];

        return $messages[$code];
    }

    /** Libellé, aide et options HelperForm de chaque champ, dans l'ordre d'affichage. */
    private function inputs()
    {
        $inputs = [
            'ACTIVE' => ['switch', $this->l('Afficher la barre'), $this->l('Pensez à désactiver le module « Bannière d\'information » (infobanner) pour ne pas afficher deux bandeaux.')],
            'RATING' => ['text', $this->l('Note moyenne'), $this->l('Ex. 4,8. Mettre 0 pour masquer les étoiles.'), ['class' => 'fixed-width-sm', 'suffix' => '/ 5']],
            'RATING_TEXT' => ['text', $this->l('Texte de réassurance'), $this->l('Ex. « Nos clients nous font confiance depuis 1985 ».')],
            'RATING_TEXT_SHORT' => ['text', $this->l('Texte court (mobile)'), $this->l('Affiché sous 768 px pour tenir sur une ligne. Laisser vide pour garder le texte complet.')],
            'RATING_LINK' => ['text', $this->l('Lien des avis (facultatif)'), $this->l('Page des avis clients : https://… ou /chemin. Vide = pas de lien.')],
        ];
        for ($i = 1; $i <= PmTopBarSettings::MAX_MESSAGES; ++$i) {
            $inputs['MSG_' . $i] = [
                'textarea',
                sprintf($this->l('Message promo n° %d'), $i),
                $i === 1
                    ? $this->l('Une ligne courte. Collez en texte brut (Ctrl+Maj+V) ; classes et aria-hidden sont retirés à l\'enregistrement.')
                    : $this->l('Laisser vide pour ne pas l\'afficher.'),
                ['autoload_rte' => true, 'rows' => 2],
            ];
        }

        return $inputs + [
            'INTERVAL' => ['text', $this->l('Défilement automatique'), $this->l('0 = pas de défilement automatique (chevrons uniquement). Recommandé : 5 à 7.'), ['class' => 'fixed-width-sm', 'suffix' => $this->l('secondes')]],
            'BG_RATING' => ['color', $this->l('Fond — avis')],
            'BG_PROMO' => ['color', $this->l('Fond — messages promo')],
            'COLOR_TEXT' => ['color', $this->l('Couleur du texte et des chevrons')],
            'COLOR_STARS' => ['color', $this->l('Couleur des étoiles'), $this->l('Gardez un contraste suffisant avec le fond « avis » (au moins 3:1).')],
        ];
    }

    private function label($name)
    {
        return $this->inputs()[$name][1];
    }

    private function form()
    {
        $fields = [];
        foreach ($this->inputs() as $name => $in) {
            $field = ['type' => $in[0], 'label' => $in[1], 'name' => PmTopBarSettings::PREFIX . $name, 'lang' => PmTopBarSettings::isLang($name)];
            if (!empty($in[2])) {
                $field['desc'] = $in[2];
            }
            if ($in[0] === 'switch') {
                $field += ['is_bool' => true, 'values' => [
                    ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Oui')],
                    ['id' => 'active_off', 'value' => 0, 'label' => $this->l('Non')],
                ]];
            }
            $fields[] = $field + (isset($in[3]) ? $in[3] : []);
        }

        return ['form' => [
            'legend' => ['title' => $this->module->displayName . ' — v' . $this->module->version, 'icon' => 'icon-cogs'],
            'input' => $fields,
            'submit' => ['title' => $this->l('Enregistrer')],
        ]];
    }

    private function helper()
    {
        $context = Context::getContext();
        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this->module;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->submit_action = self::SUBMIT;
        $helper->currentIndex = $context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->module->name . '&tab_module=' . $this->module->tab . '&module_name=' . $this->module->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => PmTopBarSettings::formValues(),
            'languages' => $context->controller->getLanguages(),
            'id_language' => $context->language->id,
        ];

        return $helper;
    }

    private function l($string)
    {
        return $this->module->l($string, 'pmtopbar');
    }
}
