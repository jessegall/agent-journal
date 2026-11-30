<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Layout\LayoutPartData;

/**
 * A test domain page's layout: each of its texts as a plain line.
 */
final readonly class TextsLayout
{
    /**
     * @param  list<string>  $texts
     */
    public static function of(string $key, array $texts): DeclaredLayoutData
    {
        $lines = array_map(
            fn (string $text, int $index) => LayoutPartData::build()->asText()->key("text-{$index}")->value($text)->finish(),
            $texts,
            array_keys($texts),
        );

        return DeclaredLayoutData::build()
            ->root(LayoutPartData::build()->asBox()->key($key)->style('stack')->children(...$lines)->finish())
            ->finish();
    }
}
