<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\AgentSession;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SessionSubject;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the agent session its source gives.
 */
final readonly class SessionScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return SessionSubject::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, AgentSession::class);
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        /**
         * @var class-string<SessionSubject> $subject the catalogue has checked it implements the contract
         */
        $this->restrictBySource($query, $context, 'string', $subject::restrictToSession(...));
    }
}
