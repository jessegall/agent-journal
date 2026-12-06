<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Http\Contracts\ScrollPages;
use Inertia\ScrollProp;

/**
 * An Inertia scroll over the pages a reader resolves.
 *
 * @template TPage
 *
 * @extends ScrollProp<TPage>
 */
final class ScrolledList extends ScrollProp
{
    /**
     * @param  ScrollPages<TPage>  $reader
     */
    public function __construct(ScrollPages $reader, string|null $identity = null)
    {
        $items = $reader->itemsField();

        parent::__construct($reader->resolve(...), $items, $reader->pagesAround(...));

        if ($identity !== null) {
            $this->matchOn($items.'.'.$identity);
        }
    }
}
