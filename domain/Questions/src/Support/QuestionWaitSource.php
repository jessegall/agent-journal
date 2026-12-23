<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Contracts\SubagentWaitSource;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Override;

/**
 * Reads questions that a subagent still needs a user to answer.
 */
final readonly class QuestionWaitSource implements SubagentWaitSource
{
    #[Override]
    public function waitsForUser(Actor $agent, string $inboxId): bool
    {
        return Question::query()->forActor($agent)->inInbox($inboxId)->open()->exists();
    }

    #[Override]
    public function waitingActorIds(array $actorIds): array
    {
        return Question::query()->open()->whereIn('actor_id', $actorIds)->distinct()->pluck('actor_id')->all();
    }

    #[Override]
    public function reloadSignals(): array
    {
        return [QuestionEvent::class];
    }
}
