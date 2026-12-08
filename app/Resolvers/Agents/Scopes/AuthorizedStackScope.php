<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Agents\Models\AgentStackRecord;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Exceptions\StackMissing;
use App\States\Data\StackTarget;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps the stack the target its source gives is authorized for, and refuses a target that has none as a missing
 * stack.
 */
final readonly class AuthorizedStackScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'target';
    }

    public function predicate(): string
    {
        return 'authorizedFor';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, AgentStackRecord::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, StackTarget::class);
    }

    public function missing(ResolverContext $context): Exception
    {
        return $this->sourceValue($context, StackTarget::class)->map(self::missingStack(...))->get();
    }

    private static function missingStack(StackTarget $target): StackMissing
    {
        $description = $target->description();

        return StackMissing::forTarget($description);
    }
}
