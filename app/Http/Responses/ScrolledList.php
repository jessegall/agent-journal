<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Http\Contracts\ScrollPages;
use Inertia\Inertia;
use Inertia\ScrollProp;

/**
 * An Inertia infinite scroll over the pages a reader resolves, each item matched on its identity.
 */
final class ScrolledList
{
    /**
     * @template TPage
     *
     * @param  ScrollPages<TPage>  $reader
     * @return ScrollProp<TPage>
     */
    public static function make(ScrollPages $reader, string $identity): ScrollProp
    {
        $items = $reader->itemsField();

        return Inertia::scroll($reader->resolve(...), wrapper: $items, metadata: $reader->pagesAround(...))
            ->matchOn($items.'.'.$identity);
    }
}
