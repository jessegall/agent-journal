<?php

declare(strict_types=1);

namespace App\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Navigation\Contracts\NavigationChildren;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\NavigationItem;
use App\Records\Contracts\CountResolver;

/**
 * A checked navigation item of an installed domain: its full key, the route of the page it opens, and its checked
 * children.
 */
final readonly class RegisteredNavigation
{
    /**
     * @param  string|null  $routeName  null for an item that only holds children
     * @param  list<RegisteredNavigation>  $children
     */
    private function __construct(
        public DomainClient $owner,
        public NavigationItem $navigationItem,
        public string $key,
        public string|null $routeName,
        public array $children,
    ) {}

    public static function of(DomainClient $owner, NavigationItem $item): self
    {
        $key = $owner->fullKey('navigation', $item->key);

        $namedClasses = [
            NavigationChildren::class => $item->childrenResolver,
            CountResolver::class => $item->count,
            VisibilityCheck::class => $item->visibility,
        ];

        foreach (array_filter($namedClasses) as $interface => $className) {
            $owner->assertImplements($key, $className, $interface);
        }

        return new self(
            owner: $owner,
            navigationItem: $item,
            key: $key,
            routeName: $item->route,
            children: array_map(
                fn (NavigationItem $child) => self::of($owner, $child),
                $item->children,
            ),
        );
    }

    /**
     * The full keys of this item and every child below it.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return [
            $this->key,
            ...array_merge(...array_map(fn (self $child) => $child->keys(), $this->children)),
        ];
    }
}
