<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Projects\Models\HostMachineFolder;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the linked folder, of any actor, whose folder key has the digest its source gives; a source that gives none
 * keeps no folder.
 */
final readonly class LinkedKeyDigestScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'withKeyDigest';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    /**
     * @param  JournalBuilder<HostMachineFolder>  $query
     */
    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->acrossActors()->linked();
        $this->restrictBySource($query, $context, 'string');
    }
}
