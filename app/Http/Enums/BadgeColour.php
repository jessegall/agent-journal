<?php

declare(strict_types=1);

namespace App\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colour of the dot of a badge, which holds in dark and in light. Blue and red are left out: they mean at work and wrong.
 */
#[TypeScript]
enum BadgeColour: string
{
    case Lime = 'lime';
    case Pink = 'pink';
    case Yellow = 'yellow';
    case Teal = 'teal';
    case Green = 'green';
    case Orange = 'orange';
    case Violet = 'violet';

    /**
     * The multiplier of the sum that picks a colour.
     */
    private const int FACTOR = 31;

    /**
     * The colour of a key: always the same one for it.
     */
    public static function forKey(string $key): self
    {
        $colours = self::cases();
        $sum = 0;

        foreach (mb_str_split($key) as $character) {
            $sum = ($sum * self::FACTOR + mb_ord($character)) % count($colours);
        }

        return $colours[$sum];
    }
}
