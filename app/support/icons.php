<?php

/**
 * Wrapper ikon Heroicons via dependensi Composer: roelmagdaleno/php-heroicons
 * (paket membaca berkas SVG resmi Heroicons dari vendor — tanpa SVG inline di sini).
 *
 * Pemakaian di view:
 *   <?= Heroicons::users('h-5 w-5') ?>                    // statis, nama ikon = nama method
 *   <?= Heroicons::render('document-text', 'h-5 w-5') ?>  // dinamis / nama di variabel
 *
 * Tipe: 'outline' (default) atau 'solid'. Ikon tak dikenal jatuh ke 'document-text'.
 */

use PHPHeroIcons\Icon;

if (!class_exists('Heroicons')) {
    class Heroicons
    {
        public const FALLBACK = 'document-text';

        /** Heroicons::bolt('h-5 w-5') — nama ikon sebagai nama method. */
        public static function __callStatic(string $name, array $arguments): string
        {
            return self::render($name, $arguments[0] ?? 'h-5 w-5', $arguments[1] ?? 'outline');
        }

        /** Heroicons::render('pencil-square', 'h-5 w-5', 'outline'). */
        public static function render(string $name, string $class = 'h-5 w-5', string $type = 'outline'): string
        {
            $attrs = ['class' => $class];

            $icon = (new Icon())->return($name, $attrs, $type);

            if ($icon === null) {
                $icon = (new Icon())->return(self::FALLBACK, $attrs, $type);
            }

            return (string) $icon;
        }
    }
}
