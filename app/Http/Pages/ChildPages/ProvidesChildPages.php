<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Http\Pages\ChildPages\Exceptions\ChildPageRefused;
use App\Support\Reflection\Reflector;
use Illuminate\Container\Container;

/**
 * Keeps a page's registered child pages in the journal's child page registry, under the class that uses the trait, so
 * a child page that extends its parent finds its parent's children too. A child that does not extend the page is
 * refused when it is registered.
 *
 * @phpstan-require-implements ChildPageProvider
 */
trait ProvidesChildPages
{
    /**
     * @throws ChildPageRefused
     */
    public static function registerChild(string $page): void
    {
        if (! Reflector::of($page)->isSubclassOf(self::class)) {
            throw ChildPageRefused::notExtending($page, self::class);
        }

        Container::getInstance()->make(ChildPageRegistry::class)->add(self::class, $page);
    }

    public static function childPages(): array
    {
        return Container::getInstance()->make(ChildPageRegistry::class)->childrenOf(self::class);
    }

    public static function registerParentRoute(string $route): void
    {
        Container::getInstance()->make(ChildPageRegistry::class)->registerParentRoute(self::class, $route);
    }
}
