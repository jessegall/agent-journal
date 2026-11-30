<?php

declare(strict_types=1);

namespace App\Http\Components\Heading;

use App\Http\Components\Layout\LayoutPartData;
use App\Support\Layout\DeclaredLayoutData;

/**
 * A standalone page as the design draws it: a fixed head bar holding its parts, with its border across the content
 * width, above a body that scrolls.
 */
final readonly class HeadedPage
{
    /**
     * @param  list<LayoutPartData>  $parts
     */
    public static function of(string $key, array $parts, LayoutPartData $body): DeclaredLayoutData
    {
        return DeclaredLayoutData::build()
            ->root(
                LayoutPartData::build()
                    ->asBox()
                    ->key($key)
                    ->style('page')
                    ->children(
                        LayoutPartData::build()
                            ->asBox()
                            ->key('header')
                            ->style('page-head')
                            ->children(...$parts)
                            ->finish(),
                        $body,
                    )
                    ->finish(),
            )
            ->finish();
    }
}
