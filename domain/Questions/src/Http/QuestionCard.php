<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Override;

/**
 * The card of a question, which is answered on the card itself.
 */
#[ReloadSignal(QuestionEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Question::class, QuestionCardData::class, showsOnlyWhereMarked: true)]
final readonly class QuestionCard extends RecordCard
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idsSeenBy(array $recordIds, Actor $viewer): array
    {
        return Question::query()->visibleTo($viewer)->whereKey($recordIds)->textsOf('id');
    }

    /**
     * {@inheritDoc}
     *
     * The names of those who answered are read at once for all the questions.
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        $questions = Question::query()->findMany($recordIds);

        $answerers = $questions->flatMap(
            static fn (Question $question): array => [...$question->answered_by_actor_id],
        );

        $names = $this->names->namesOrGone($answerers->unique()->values()->all());

        foreach ($questions as $question) {
            $question->withAnswererName(
                $question->answered_by_actor_id->flatMap(
                    static fn (string $actorId): Option => Option::fromArraysValue($names, $actorId),
                ),
            );
        }

        return $questions;
    }
}
