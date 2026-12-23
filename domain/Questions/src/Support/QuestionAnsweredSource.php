<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventSource;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Models\Question;
use Override;

/** Routes an answer to the chat in which the question is shown. */
#[SourceOf(QuestionAnswered::class, hasWords: false)]
final readonly class QuestionAnsweredSource implements EventSource
{
    public function __construct(private InboxesApi $inboxes) {}

    /** @param QuestionAnswered $event */
    #[Override]
    public function routesOf(BusMessage $event): array
    {
        if (! isset($event->origin)) {
            return [];
        }

        $subject = RecordReference::to(Question::class, $event->questionId);

        foreach ($event->inboxId as $inboxId) {
            $place = RecordReference::to(Inbox::class, $inboxId);

            if ($this->inboxes->exists($inboxId) && $this->reaches($place, $subject)) {
                return [$event->origin->routeIn($place, $subject)];
            }
        }

        return [];
    }

    /** @param QuestionAnswered $event */
    #[Override]
    public function routesFor(BusMessage $event, Actor $actor): array
    {
        foreach ($this->routesOf($event) as $route) {
            $place = RecordReference::fromText($route->place);
            $visible = InboxFilters::visibleTo($actor)->only($place->id);

            if ($this->inboxes->findMany($visible)->isNotEmpty()) {
                return [$route];
            }
        }

        return [];
    }

    /** Whether the question is still shown in this chat. */
    public function reaches(RecordReference $place, RecordReference $subject): bool
    {
        if (! $place->isOf(Inbox::class) || ! $subject->isOf(Question::class)) {
            return false;
        }

        return Question::findById($subject->id)
            ->flatMap(static fn (Question $question) => $question->answeredInboxId())
            ->select($place->id)->isDefined();
    }
}
