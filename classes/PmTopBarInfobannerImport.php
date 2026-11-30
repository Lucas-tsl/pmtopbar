<?php
/**
 * Reprise des réglages du module « infobanner » (Mink / Prestaddons) à l'installation :
 * son message devient le message promo n° 1, sa couleur le fond des messages promo.
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class PmTopBarInfobannerImport
{
    /** Surcharges des valeurs par défaut, prêtes pour PmTopBarSettings::installDefaults(). */
    public static function overrides()
    {
        $overrides = [];
        $messages = self::decode(Configuration::get('ib_banner_text'));
        if ($messages) {
            $overrides['MSG_1'] = $messages;
        }
        list($color, $error) = PmTopBarValidator::check('color', (string) Configuration::get('ib_banner_bg_color'));
        if ($error === null) {
            $overrides['BG_PROMO'] = $color;
        }

        return $overrides;
    }

    /**
     * « ib_banner_text » = rawurlencode(serialize([id_lang => html])).
     *
     * @return array<int, string> [id_lang => html nettoyé]
     */
    public static function decode($raw)
    {
        $texts = $raw ? @unserialize(rawurldecode($raw), ['allowed_classes' => false]) : null;
        if (!is_array($texts)) {
            return [];
        }
        $out = [];
        foreach ($texts as $id => $html) {
            $out[(int) $id] = PmTopBarHtmlCleaner::clean($html);
        }

        return $out;
    }
}
