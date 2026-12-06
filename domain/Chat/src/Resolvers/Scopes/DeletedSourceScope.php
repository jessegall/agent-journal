<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Keeps the chats that dock the record a deletion fact names.
 */
final readonly class DeletedSourceScope implements Scope
{
    public function predicate(): string
    {
        return 'docking';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $type = $context->value(new Bind('recordType'));
        $id = $context->value(new Bind('recordId'));

        $query->{$this->predicate()}(new DockIdentity($type, $id));
    }
}
