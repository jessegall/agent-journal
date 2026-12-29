<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use Domain\Core\Agents\Contracts\WorkWaitSource;
use Domain\Questions\Models\Question;
use Override;

/**
 * Reads questions that a child agent still needs a user to answer.
 */
final readonly class QuestionWaitSource implements WorkWaitSource
{
    #[Override]
    public function askedInboxIds(array $actorIds): array
    {
        $questions = Question::query()->open()->forActorIds($actorIds)
            ->distinct()
            ->toBase()
            ->get(['actor_id', 'inbox_id', 'shown_inbox_id']);

        $asked = [];

        foreach ($questions as $question) {
            $inboxIds = array_filter([$question->inbox_id, $question->shown_inbox_id]);
            $actorId = (string) $question->actor_id;

            $asked[$actorId] = array_values(array_unique([...$asked[$actorId] ?? [], ...$inboxIds]));
        }

        return $asked;
    }

    #[Override]
    public function waitingActorIds(array $actorIds): array
    {
        $questions = Question::query()->open()->forActorIds($actorIds);

        return $questions->distinct()->pluck('actor_id')->map(strval(...))->values()->all();
    }
}
