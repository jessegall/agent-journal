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

/**
 * Keeps the records of the agent session its source gives.
 */
final readonly class SessionScope implements SourcedScope
{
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
        $sessionId = SourceValues::recordIdOf($this->source, $context);

        /**
         * @var class-string<SessionSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToSession($query, $sessionId);
    }
}
