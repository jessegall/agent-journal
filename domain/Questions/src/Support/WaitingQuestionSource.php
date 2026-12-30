<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Override;

/**
 * The questions without an answer, for whoever may write in their chat and for the user of the agent that asked.
 *
 * @extends WaitingQuerySource<Question>
 */
#[ForRecord(Question::class)]
#[ReloadSignal(QuestionEvent::class)]
final readonly class WaitingQuestionSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return Question::query()->open();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->answerableBy($viewer->actor, $viewer->actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->forActorIds($actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->title,
            Icon::Speech,
            route('questions.show', $record->id),
            $record->created_at,
            self::chatOf($record),
            new Some($record->actor_id),
        );
    }

    /**
     * The chat in which a user sees the question; none for one that was put in no chat.
     *
     * @param  Question  $question
     * @return Option<RecordReference>
     */
    private static function chatOf(Question $question): Option
    {
        return $question->shown_inbox_id
            ->orElse($question->inbox_id)
            ->map(RecordReference::to(Inbox::class, ?));
    }
}
