<?php

namespace App\Site;

/**
 * Picks which of our own drawings fits a defect, from the words in its RDW description.
 * The drawings are in resources/views/components/defect-icon.blade.php: made by us, so no rights of others.
 * When no group fits we show no drawing, rather than a wrong one.
 */
class DefectIcon
{
    /** In this order: "Remlicht" is a light and "Stofhoes aandrijfas" a rubber cover, so those come before brakes and chassis. */
    public const GROUPS = [
        'verlichting' => '/\b(dim|rem|mist|groot|stads|dagrij|achter|breedte|knipper)?licht|verlichting|koplamp|\blamp|richtingaanwijzer|reflector/u',
        'zicht' => '/\bruit|wisser|sproeier|spiegel/u',
        'banden' => '/\bband/u',
        'stofhoes' => '/stofhoes|aandrijfas|homokineet/u',
        'remmen' => '/\brem|(trommel|schijf|hand|voet|parkeer)rem/u',
        'uitlaat' => '/uitlaat|roetfilter|katalysator|emissie/u',
        'onderstel' => '/fusee|\bstuur|spoorstang|draagarm|schokdemper|\bveer|wiellager|stabilisator/u',
        'vloeistof' => '/lekkage|vloeistof|\bolie/u',
    ];

    public static function for(string $description): ?string
    {
        $description = mb_strtolower($description);

        foreach (self::GROUPS as $group => $pattern) {
            if (preg_match($pattern, $description)) {
                return $group;
            }
        }

        return null;
    }
}
