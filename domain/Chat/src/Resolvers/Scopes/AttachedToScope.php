<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the chats an actor is attached to, the actor the method is handed under the path.
 */
final readonly class AttachedToScope implements Scope
{
    /**
     * @param  string  $path  where what the method is handed holds the value
     */
    public function __construct(private string $path = 'actor') {}

    public function predicate(): string
    {
        return 'attachedTo';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $actor = $context->value(new Bind($this->path));

        $query->{$this->predicate()}($actor);
    }
}
