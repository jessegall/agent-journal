<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the chats an actor is attached to: the actor of what the method is handed, or who is signed in.
 */
final readonly class AttachedToScope implements ClassScope
{
    /**
     * @param  Bind  $source  where the actor is read: the handed value's actor, or who is signed in
     */
    public function __construct(private Bind $source = new Bind('actor')) {}

    public function predicate(): string
    {
        return 'attachedTo';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $actor = $context->value($this->source);

        $query->{$this->predicate()}($actor);
    }
}
