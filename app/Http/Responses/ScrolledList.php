<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Http\Contracts\ScrollPageResolver;
use Closure;
use Inertia\Inertia;
use Inertia\ScrollProp;

/**
 * Builds the Inertia scroll over the pages a reader resolves: its items field, its metadata and its match identity.
 */
final class ScrolledList
{
    /**
     * A scroll over a reader that already exists.
     *
     * @return ScrollProp<mixed>
     */
    public static function selected(ScrollPageResolver $reader, string|null $identity = null): ScrollProp
    {
        return self::delayed($reader::class, fn (Closure $use) => $use($reader), $identity);
    }

    /**
     * A scroll whose reader is made only when Inertia reads the value: $within hands the reader to the operation.
     *
     * @param  class-string<ScrollPageResolver<mixed>>  $class
     * @param  Closure(Closure(ScrollPageResolver<mixed>): mixed): mixed  $within
     * @return ScrollProp<mixed>
     */
    public static function delayed(string $class, Closure $within, string|null $identity = null): ScrollProp
    {
        $field = $class::itemsField();
        $prop = Inertia::scroll(
            fn () => $within(fn (ScrollPageResolver $reader) => $reader->resolve()),
            wrapper: $field,
            metadata: fn (mixed $page) => $within(fn (ScrollPageResolver $reader) => $reader->pagesAround($page)),
        );

        if ($identity === null) {
            return $prop;
        }

        return $prop->matchOn($field.'.'.$identity);
    }
}
