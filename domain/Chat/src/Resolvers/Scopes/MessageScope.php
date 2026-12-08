<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the message its source gives, such as a pin of that message, through the model's ofMessageId
 * predicate.
 */
final readonly class MessageScope implements ClassScope, SourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'messageId';
    }

    public function predicate(): string
    {
        return 'ofMessageId';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Message::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}
