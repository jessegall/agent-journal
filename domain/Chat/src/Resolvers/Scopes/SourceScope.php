<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the chat messages that show one source, the record identity the method is handed under the path.
 */
final readonly class SourceScope implements Scope
{
    /**
     * @param  string  $path  where what the method is handed holds the value
     */
    public function __construct(private string $path = 'source') {}

    public function predicate(): string
    {
        return 'forSourceKey';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $source = $context->value(new Bind($this->path));

        $query->{$this->predicate()}($source->type, $source->id);
    }
}
