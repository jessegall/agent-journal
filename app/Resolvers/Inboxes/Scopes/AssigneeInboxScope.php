<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Scopes;

use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Models\Inbox;
use App\Models\Support\JournalBuilder;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps the named inbox an assignment to the assignee its source gives goes to, and refuses an assignee whose inbox is
 * gone.
 */
final readonly class AssigneeInboxScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'assignee';
    }

    public function predicate(): string
    {
        return 'namedFor';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Inbox::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, AssigneeIdentity::class);
    }

    public function missing(ResolverContext $context): Exception
    {
        return $this->sourceValue($context, AssigneeIdentity::class)->map(self::unavailable(...))->get();
    }

    private static function unavailable(AssigneeIdentity $assignee): AssigneeUnavailable
    {
        return AssigneeUnavailable::forActor($assignee);
    }
}
