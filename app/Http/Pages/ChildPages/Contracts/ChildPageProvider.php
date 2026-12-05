<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages\Contracts;

/**
 * A page with a slot that a child page fills; any domain or plugin may register a child for it.
 */
interface ChildPageProvider
{
    /**
     * Adds a child page to this page's children.
     *
     * @param  class-string<ChildPage>  $childPage
     */
    public static function registerChild(string $childPage): void;

    /**
     * The child pages registered for this page, in their order.
     *
     * @return list<class-string<ChildPage>>
     */
    public static function childPages(): array;
}
