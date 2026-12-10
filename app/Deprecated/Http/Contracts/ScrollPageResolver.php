<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Contracts;

use Inertia\ProvidesScrollMetadata;

/**
 * A resolver whose page is one page of a list Inertia's infinite scroll grows: the field that holds the page's items,
 * and where the page sits among the others.
 *
 * @template TPage
 *
 * @deprecated
 */
interface ScrollPageResolver
{
    /**
     * @return TPage
     */
    public function resolve(): mixed;

    /**
     * The field of the page that holds its items, the one each further page is added to.
     */
    public static function itemsField(): string;

    /**
     * @param  TPage  $page
     */
    public function pagesAround(mixed $page): ProvidesScrollMetadata;
}
