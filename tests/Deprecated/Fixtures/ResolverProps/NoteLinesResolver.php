<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use Inertia\ScrollMetadata;

/**
 * Resolves the first page of a note's lines, with the line the next page starts after, counting each time it is made.
 *
 * @extends PageDataResolver<array{lines: list<string>, next: string}>
 *
 * @implements ScrollPageResolver<array{lines: list<string>, next: string}>
 */
final class NoteLinesResolver extends PageDataResolver implements ScrollPageResolver
{
    public const string PAGE_NAME = 'linesAfter';

    public function __construct(ResolverCallCounter $calls)
    {
        $calls->count++;
    }

    protected function resolveValue(): array
    {
        return ['lines' => ['Milk', 'Bread'], 'next' => 'Bread'];
    }

    public static function itemsField(): string
    {
        return 'lines';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata(self::PAGE_NAME, null, $page['next'], 1);
    }
}
