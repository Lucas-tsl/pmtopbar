<?php
/**
 * Validation et normalisation d'une valeur saisie selon son type (fonctions pures).
 *
 * @author    Lucas Troteseil <https://lucas-troteseil.fr/>
 * @copyright 2026 Lucas Troteseil
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class PmTopBarValidator
{
    const MAX_INTERVAL = 30;

    /**
     * @return array{0: mixed, 1: string|null} [valeur normalisée, code d'erreur ou null]
     */
    public static function check($type, $raw)
    {
        $value = is_string($raw) ? trim($raw) : $raw;
        switch ($type) {
            case 'bool':
                return [(int) (bool) $value, null];
            case 'rating':
                $value = str_replace(',', '.', (string) $value);
                if ($value === '') {
                    return ['0', null];
                }

                return is_numeric($value) && $value >= 0 && $value <= 5
                    ? [(string) round((float) $value, 1), null]
                    : [null, 'rating'];
            case 'int':
                return ctype_digit((string) $value) && (int) $value <= self::MAX_INTERVAL
                    ? [(int) $value, null]
                    : [null, 'int'];
            case 'url':
                return $value === '' || strpos($value, '/') === 0 || self::isAbsoluteUrl($value)
                    ? [$value, null]
                    : [null, 'url'];
            case 'color':
                return preg_match('/^#[0-9a-f]{6}$/i', (string) $value)
                    ? [strtoupper($value), null]
                    : [null, 'color'];
            case 'html':
                return [PmTopBarHtmlCleaner::clean($value), null];
            default: // text
                return [trim(strip_tags((string) $value)), null];
        }
    }

    private static function isAbsoluteUrl($url)
    {
        return class_exists('Validate') ? Validate::isAbsoluteUrl($url) : (bool) preg_match('#^https?://\S+$#i', $url);
    }
}
