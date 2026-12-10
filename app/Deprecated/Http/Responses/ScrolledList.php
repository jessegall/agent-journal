<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\DelayedResolver;
use Closure;
use Inertia\Inertia;
use Inertia\ProvidesScrollMetadata;
use Inertia\ScrollProp;

/**
 * Builds the Inertia scroll over the pages a reader resolves: its items field, its metadata and its match identity.
 *
 * @deprecated
 */
final class ScrolledList
{
    /**
     * A scroll over a reader that already exists.
     *
     * @param  ScrollPageResolver<mixed>  $reader
     * @return ScrollProp<mixed>
     */
    public static function selected(ScrollPageResolver $reader, string|null $identity = null): ScrollProp
    {
        return self::scroll($reader::itemsField(), $reader->resolve(...), $reader->pagesAround(...), $identity);
    }

    /**
     * A scroll whose reader is made only when Inertia reads the value.
     *
     * @param  class-string<ScrollPageResolver<mixed>>  $class
     * @return ScrollProp<mixed>
     */
    public static function delayed(string $class, DelayedResolver $reader, string|null $identity = null): ScrollProp
    {
        return self::scroll($class::itemsField(), $reader->resolve(...), $reader->pagesAround(...), $identity);
    }

    /**
     * @param  Closure(): mixed  $items
     * @param  Closure(mixed): ProvidesScrollMetadata  $metadata
     * @return ScrollProp<mixed>
     */
    private static function scroll(
        string $field,
        Closure $items,
        Closure $metadata,
        string|null $identity = null,
    ): ScrollProp {
        $scroll = Inertia::scroll($items, wrapper: $field, metadata: $metadata);

        if ($identity === null) {
            return $scroll;
        }

        return $scroll->matchOn($field.'.'.$identity);
    }
}
