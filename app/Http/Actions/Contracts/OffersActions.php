<?php

declare(strict_types=1);

namespace App\Http\Actions\Contracts;

use App\Http\Data\PageActionData;
use Closure;

/**
 * Something on a page that offers actions, such as a menu or the sections of a record.
 */
interface OffersActions
{
    /**
     * The same with only the actions the closure keeps.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return static
     */
    public function offering(Closure $isOffered): static;
}
