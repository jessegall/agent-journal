<?php

declare(strict_types=1);

namespace App\Http\Components\Native;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;

/**
 * A page that is one native part at full height, with no head and no padding, such as Home or a terminal.
 */
final readonly class NativePage
{
    public static function of(string $key, Component $native): LayoutTree
    {
        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key($key)
                    ->style(BoxStyle::Full)
                    ->children($native)
                    ->finish(),
            )
            ->finish();
    }
}
