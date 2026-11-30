<?php
/**
 * Nettoie le HTML collé depuis une page web ou une interface de chat : supprime aria-hidden
 * (qui masquait le message aux lecteurs d'écran), classes, data-*, scripts et éléments vides.
 * Le texte, le gras, les liens et les styles en ligne restent.
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class PmTopBarHtmlCleaner
{
    const SCRIPTS = '#<script\b[^>]*>.*?</script>#is';
    const JUNK_ATTRIBUTES = '/\s(?:aria-hidden|class|dir|role|data-[a-z0-9_-]+|aria-(?:label|describedby|busy))="[^"]*"/i';
    // vide = espaces, &nbsp; ou espace insécable brute (octets UTF-8 C2 A0)
    const EMPTY_ELEMENT = '#<(div|p|span|strong|em|b|i)\b[^>]*>(?:\s|&nbsp;|\xC2\xA0)*</\1>#i';

    public static function clean($html)
    {
        $html = preg_replace([self::SCRIPTS, self::JUNK_ATTRIBUTES], '', (string) $html);
        // 3 passes : un élément vidé peut en vider un autre (imbrication)
        for ($n = 0; $n < 3; ++$n) {
            $html = preg_replace(self::EMPTY_ELEMENT, '', $html);
        }

        return trim($html);
    }

    /** Vrai si le HTML contient du texte visible (une espace insécable seule ne compte pas). */
    public static function hasText($html)
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8');

        return trim(str_replace("\xC2\xA0", ' ', $text)) !== '';
    }
}
