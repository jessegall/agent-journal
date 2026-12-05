<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages\Data;

use App\Http\Pages\ChildPages\Contracts\ChildPage;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tab of a page with tabs: its key, its name, how many records it holds and the address of its page.
 */
#[TypeScript]
final class ChildPageTabData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int|Optional $count,
        public readonly string $href,
    ) {}

    /**
     * The tabs of the given child pages, in their order, each counted for the record and addressed by its route values.
     *
     * @param  list<class-string<ChildPage>>  $pages
     * @param  array<string, string|int>  $routeValues
     * @return list<self>
     */
    public static function tabsOf(array $pages, array $routeValues, string $targetId): array
    {
        $tabs = [];

        foreach ($pages as $page) {
            $href = route($page::route(), $routeValues, false);
            $count = $page::countFor($targetId);
            $tabs[] = new self($page::key(), $page::label(), $count, $href);
        }

        return $tabs;
    }
}
