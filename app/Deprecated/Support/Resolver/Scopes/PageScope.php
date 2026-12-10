<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\ScopeSource;
use App\Deprecated\Support\Resolver\Contracts\SourcedScope;
use App\Deprecated\Support\Resolver\EntryPath;
use App\Deprecated\Support\Resolver\ResolverContext;

/**
 * The page of records its source gives, for a paginated reader: it narrows nothing, so it fits every model, and the
 * paginator reads its page of the records the other scopes keep.
 *
 * @deprecated
 */
final readonly class PageScope implements SourcedScope
{
    public readonly ScopeSource $source;

    /**
     * @param  string | ScopeSource  $source  the path of the page among what the method is handed, or a source
     */
    public function __construct(string|ScopeSource $source)
    {
        $this->source = self::sourceOf($source);
    }

    public function predicate(): string
    {
        return '';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void {}

    private static function sourceOf(string|ScopeSource $source): ScopeSource
    {
        if (self::isSourceText($source)) {
            return new EntryPath($source);
        }

        return $source;
    }

    /** @phpstan-assert-if-true string $source */
    private static function isSourceText(string|ScopeSource $source): bool
    {
        return is_string($source);
    }
}
