<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Domain\Questions\Commands\DeliverWaitingQuestionAnswers\DeliverWaitingQuestionAnswersCommand;

/**
 * Keeps one batch of the answer notices not yet delivered to the recipient its source gives, oldest first, through the
 * model's undeliveredFor predicate.
 */
final readonly class WaitingAnswerNoticeScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'undeliveredFor';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, ActorReference::class);
        $query->limit(DeliverWaitingQuestionAnswersCommand::BATCH);
    }
}
