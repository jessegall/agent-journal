<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;

/**
 * The child pages registered for each page, filled once while the journal boots; it holds class names only.
 */
final class ChildPageRegistry
{
    /**
     * @var array<class-string<ChildPageProvider>, list<class-string<ChildPage>>>
     */
    private array $children = [];

    /**
     * @param  class-string<ChildPageProvider>  $parent
     * @param  class-string<ChildPage>  $child
     */
    public function add(string $parent, string $child): void
    {
        $this->children[$parent][] = $child;
    }

    /**
     * The children registered for the page, lowest position first.
     *
     * @param  class-string<ChildPageProvider>  $parent
     * @return list<class-string<ChildPage>>
     */
    public function childrenOf(string $parent): array
    {
        $children = $this->children[$parent] ?? [];
        usort($children, self::byPosition(...));

        return $children;
    }

    /**
     * @param  class-string<ChildPage>  $first
     * @param  class-string<ChildPage>  $second
     */
    private static function byPosition(string $first, string $second): int
    {
        return $first::position() <=> $second::position();
    }
}
