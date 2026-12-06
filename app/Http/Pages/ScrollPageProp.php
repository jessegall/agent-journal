<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Contracts\ScrollPages;
use Inertia\Inertia;
use Inertia\ScrollProp;

final class ScrollPageProp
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
