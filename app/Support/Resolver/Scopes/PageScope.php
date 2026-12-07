<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;

/**
 * The page of records its source gives, for a paginated reader: it narrows nothing, so it fits every model, and the
 * paginator reads its page of the records the other scopes keep.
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

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void {}

    private static function sourceOf(string|ScopeSource $source): ScopeSource
    {
        if (self::isSourceText($source)) {
            return new Bind($source);
        }

        return $source;
    }

    /** @phpstan-assert-if-true string $source */
    private static function isSourceText(string|ScopeSource $source): bool
    {
        return is_string($source);
    }
}
