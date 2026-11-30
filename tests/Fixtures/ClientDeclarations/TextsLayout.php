<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\LayoutText;

/**
 * A test domain page's layout: each of its texts as a plain line.
 */
final readonly class TextsLayout
{
    /**
     * @param  list<string>  $texts
     */
    public static function of(string $key, array $texts): LayoutTree
    {
        $lines = array_map(
            fn (string $text, int $index) => LayoutText::build()->key("text-{$index}")->text($text)->finish(),
            $texts,
            array_keys($texts),
        );

        return LayoutTree::build()
            ->root(LayoutBox::build()->key($key)->style(BoxStyle::Stack)->children(...$lines)->finish())
            ->finish();
    }
}
