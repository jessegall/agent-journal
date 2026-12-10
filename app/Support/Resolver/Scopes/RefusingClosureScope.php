<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\EntryPath;
use App\Support\Resolver\ResolverContext;
use Closure;
use Exception;

/**
 * A generated narrowing whose model names the refusal for finding no record by it, such as DocumentMissing for a
 * reference no document has: the resolver refuses a missing record with that refusal instead of its own.
 */
final readonly class RefusingClosureScope implements RefusingSourcedScope
{
    /**
     * The narrowing takes its values as given, so it reads none from what the method is handed.
     */
    public ScopeSource $source;

    /**
     * @param  Closure(): Exception  $refusal
     */
    public function __construct(private ClosureScope $narrowing, private Closure $refusal)
    {
        $this->source = new EntryPath();
    }

    public function predicate(): string
    {
        return $this->narrowing->predicate();
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->narrowing->restrict($query, $context);
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function missing(ResolverContext $context): Exception
    {
        return ($this->refusal)();
    }
}
