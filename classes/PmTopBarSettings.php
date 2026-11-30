<?php
/**
 * Réglages du module : schéma unique (type, valeur par défaut, multilingue) utilisé
 * par l'installation, la désinstallation, l'enregistrement et le formulaire.
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class PmTopBarSettings
{
    const PREFIX = 'PMTOPBAR_';
    const MAX_MESSAGES = 4;

    /**
     * nom => [type, défaut, multilingue]. Types : bool, rating, int, url, color, text, html.
     *
     * @return array<string, array{0: string, 1: mixed, 2?: bool}>
     */
    public static function fields()
    {
        $fields = [
            'ACTIVE' => ['bool', 1],
            'RATING' => ['rating', '4.8'],
            'RATING_TEXT' => ['text', 'Nos clients nous font confiance depuis 1985', true],
            'RATING_TEXT_SHORT' => ['text', 'Clients satisfaits depuis 1985', true],
            'RATING_LINK' => ['url', ''],
            'INTERVAL' => ['int', 5],
            'BG_RATING' => ['color', '#DCC7B7'],
            'BG_PROMO' => ['color', '#F2E9E2'],
            'COLOR_TEXT' => ['color', '#000000'],
            'COLOR_STARS' => ['color', '#000000'],
        ];
        for ($i = 1; $i <= self::MAX_MESSAGES; ++$i) {
            $fields['MSG_' . $i] = ['html', '', true];
        }

        return $fields;
    }

    public static function isLang($name)
    {
        $fields = self::fields();

        return !empty($fields[$name][2]);
    }

    /** @return int[] */
    public static function langIds()
    {
        return array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
    }

    /** Toutes les valeurs dans la langue donnée (chaînes). */
    public static function forLang($idLang)
    {
        $values = [];
        foreach (array_keys(self::fields()) as $name) {
            $values[$name] = (string) Configuration::get(self::PREFIX . $name, self::isLang($name) ? (int) $idLang : null);
        }

        return $values;
    }

    /** @param array<string, mixed> $values nom => valeur, ou [id_lang => valeur] si multilingue */
    public static function save(array $values)
    {
        $fields = self::fields();
        foreach ($values as $name => $value) {
            Configuration::updateValue(self::PREFIX . $name, $value, $fields[$name][0] === 'html');
        }
    }

    /** Valeurs par défaut (multilingues recopiées dans chaque langue), complétées par $overrides. */
    public static function installDefaults(array $overrides = [])
    {
        $values = [];
        foreach (self::fields() as $name => $def) {
            $values[$name] = empty($def[2]) ? $def[1] : array_fill_keys(self::langIds(), $def[1]);
            if (isset($overrides[$name])) {
                $values[$name] = is_array($values[$name])
                    ? array_replace($values[$name], array_intersect_key($overrides[$name], $values[$name]))
                    : $overrides[$name];
            }
        }
        self::save($values);

        return true;
    }

    public static function deleteAll()
    {
        foreach (array_keys(self::fields()) as $name) {
            Configuration::deleteByName(self::PREFIX . $name);
        }

        return true;
    }

    /** Valeurs pour HelperForm : clés complètes, [id_lang => valeur] pour les champs multilingues. */
    public static function formValues()
    {
        $values = [];
        foreach (array_keys(self::fields()) as $name) {
            $key = self::PREFIX . $name;
            if (!self::isLang($name)) {
                $values[$key] = Tools::getValue($key, Configuration::get($key));
                continue;
            }
            foreach (self::langIds() as $id) {
                $values[$key][$id] = Tools::getValue($key . '_' . $id, Configuration::get($key, $id));
            }
        }
        $values[self::PREFIX . 'RATING'] = str_replace('.', ',', (string) $values[self::PREFIX . 'RATING']);

        return $values;
    }
}
