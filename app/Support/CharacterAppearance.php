<?php

namespace App\Support;

/**
 * Κεντρική ρύθμιση εμφάνισης χαρακτήρα (DiceBear Open Peeps — πλήρες σώμα + swatches).
 */
final class CharacterAppearance
{
    /**
     * @return array{gender: string, skin: string, hair_color: string, shirt: string, hair_style: int}
     */
    public static function defaultConfig(): array
    {
        return [
            'gender' => 'female',
            'skin' => 'peach',
            'hair_color' => 'brown',
            'shirt' => 'ember',
            'hair_style' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $config
     * @return array{gender: string, skin: string, hair_color: string, shirt: string, hair_style: int}
     */
    public static function normalize(?array $config): array
    {
        $defaults = self::defaultConfig();
        if (! is_array($config)) {
            return $defaults;
        }

        $skins = array_keys(config('character.skin', []));
        $hairs = array_keys(config('character.hair_color', []));
        $shirts = array_keys(config('character.shirt', []));

        $gender = ($config['gender'] ?? '') === 'male' ? 'male' : 'female';
        $skin = in_array($config['skin'] ?? '', $skins, true) ? $config['skin'] : $defaults['skin'];
        $hairColor = in_array($config['hair_color'] ?? '', $hairs, true) ? $config['hair_color'] : $defaults['hair_color'];
        $shirt = in_array($config['shirt'] ?? '', $shirts, true) ? $config['shirt'] : $defaults['shirt'];

        $maxVariant = max(0, (int) config('character.hair_styles', 8) - 1);
        $hairStyle = (int) ($config['hair_style'] ?? 0);
        $hairStyle = max(0, min($maxVariant, $hairStyle));

        return [
            'gender' => $gender,
            'skin' => $skin,
            'hair_color' => $hairColor,
            'shirt' => $shirt,
            'hair_style' => $hairStyle,
        ];
    }

    public static function presetsJson(): string
    {
        return json_encode([
            'skin' => config('character.skin', []),
            'hair_color' => config('character.hair_color', []),
            'shirt' => config('character.shirt', []),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<string, mixed>|null  $config
     */
    public static function configJson(?array $config): string
    {
        return json_encode(self::normalize($config), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Ετικέτες εμφάνισης για swatches (ελληνικά).
     *
     * @return array{skin: array<string, string>, hair_color: array<string, string>, shirt: array<string, string>}
     */
    public static function swatchLabels(): array
    {
        return [
            'skin' => [
                'porcelain' => 'Πορσελάνη',
                'peach' => 'Ροδακινί',
                'tan' => 'Μαύρισμα',
                'brown' => 'Σκούρο',
                'deep' => 'Βαθύ',
            ],
            'hair_color' => [
                'black' => 'Μαύρο',
                'brown' => 'Καστανό',
                'blonde' => 'Ξανθό',
                'red' => 'Κόκκινο',
                'silver' => 'Ασημί',
                'blue' => 'Μπλε',
            ],
            'shirt' => [
                'ember' => 'Φλόγα',
                'coal' => 'Ανθρακί',
                'ice' => 'Πάγος',
                'forest' => 'Δάσος',
                'gold' => 'Χρυσό',
                'violet' => 'Μωβ',
            ],
        ];
    }

    /** Συνδέεται με HEAD_BY_STYLE στο character-avatar.js (Open Peeps head components). */
    public static function variantKeys(): array
    {
        return [
            'short3',
            'medium2',
            'long',
            'longCurly',
            'bun',
            'dreads1',
            'mohawk2',
            'afro',
        ];
    }

    /** @return list<string> */
    public static function variantLabelsEl(): array
    {
        return [
            'Κοντά',
            'Μέτρια',
            'Μακριά',
            'Σγουρά',
            'Κότσος',
            'Dreadlocks',
            'Mohawk',
            'Αφρόκομμα',
        ];
    }
}
