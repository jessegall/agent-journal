<?php

declare(strict_types=1);

namespace App\Drivers;

use Override;

/**
 * Computes the logical keys of agent images, each a full SHA-256 of its inputs in one canonical order, so the same
 * inputs always give the same key and one changed byte gives another.
 */
final readonly class ImageKeyCalculator implements Contracts\ImageKeyCalculator
{
    /**
     * The version of the recipe renderer; a renderer that writes recipes differently gives every key anew.
     */
    public const string RENDERER = 'agent-image-renderer:1';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyOf(string $type, array $inputs): string
    {
        $canonical = [
            'type' => $type,
            'renderer' => self::RENDERER,
            'inputs' => self::sorted($inputs),
        ];

        return hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * The value with the keys of every map in it sorted; a list keeps its order.
     */
    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }
}
