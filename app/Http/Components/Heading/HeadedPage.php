<?php

declare(strict_types=1);

namespace App\Http\Components\Heading;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;

/**
 * A standalone page as the design draws it: a fixed head bar holding its parts, with its border across the content
 * width, above a body that scrolls.
 */
final readonly class HeadedPage
{
    /**
     * @param  list<Component>  $parts
     */
    public static function of(string $key, array $parts, Component $body): LayoutTree
    {
        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key($key)
                    ->style(BoxStyle::Page)
                    ->children(
                        LayoutBox::build()
                            ->key('header')
                            ->style(BoxStyle::PageHead)
                            ->children(...$parts)
                            ->finish(),
                        $body,
                    )
                    ->finish(),
            )
            ->finish();
    }
}
