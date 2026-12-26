<?php

declare(strict_types=1);

namespace Domain\Comments\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Events\CommentDeleted;
use Domain\Comments\Events\CommentRead;
use Domain\Comments\Events\CommentResolved;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentTalks;
use Domain\Core\Agents\AgentActorType;
use Generator;
use Override;

/**
 * Keeps the comments an agent was told of until each is answered, dealt with or gone, and refuses a stop once for those it
 * read and left; it reminds of them again after a compaction.
 */
#[State(AgentActorType::class, 'comments.answer', uniqueBy: new Some([]))]
final class AnswerCommentsState extends ActorState
{
    /**
     * The topic of the reminder an agent gets when it wants to stop.
     */
    private const string STOP_TOPIC = 'comment';

    /**
     * The comments that wait for an answer.
     *
     * @var list<string>
     */
    public array $waitingIds = [];

    /**
     * Those of them the agent read and was not reminded of yet.
     *
     * @var list<string>
     */
    public array $unremindedIds = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->waitingIds = array_values(array_unique([...$this->waitingIds, ...$incoming->waitingIds]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->waitingIds === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Reminds of every waiting comment again once the context was compacted, as the agent no longer sees them.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        if ($call->isAfterCompaction()) {
            $this->unremindedIds = $this->waitingIds;
        }

        return [];
    }

    /**
     * Refuses the stop while a comment the agent read waits for an answer, once for each comment.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->unremindedIds === []) {
            return;
        }

        $comments = implode(', ', array_map(static fn (string $id): string => "comment:{$id}", $this->unremindedIds));
        $text = __('comments.prompts.still_waiting', ['comments' => $comments]);
        $refusal = StateResponse::refuseStop($text, new Some(self::STOP_TOPIC));

        yield $refusal;
        yield new OnDelivery($this->noteReminded(...), new Some($refusal));
    }

    // ----------[ Events ]----------

    /**
     * Keeps that the agent read the comment, so it can be reminded of it.
     *
     * @param  CommentRead  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onCommentRead(CommentRead $event): array
    {
        if ($event->actorId === $this->actorId && in_array($event->commentId, $this->waitingIds, true)) {
            $this->unremindedIds[] = $event->commentId;
        }

        return [];
    }

    /**
     * Lets go of a comment somebody answered.
     *
     * @param  CommentCreated  $event
     * @return list<never>
     */
    #[ForActor('waitingActorIds')]
    public function onCommentCreated(CommentCreated $event): array
    {
        if ($event->parentCommentId->isDefined()) {
            $this->forgetAnswered();
        }

        return [];
    }

    /**
     * Lets go of a comment whose talk is dealt with.
     *
     * @param  CommentResolved  $event
     * @return list<never>
     */
    #[ForActor('waitingActorIds')]
    public function onCommentResolved(CommentResolved $event): array
    {
        $this->forgetAnswered();

        return [];
    }

    /**
     * Lets go of a comment that was deleted.
     *
     * @param  CommentDeleted  $event
     * @return list<never>
     */
    #[ForActor('waitingActorIds')]
    public function onCommentDeleted(CommentDeleted $event): array
    {
        $this->forgetAnswered();

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Notes that the agent was reminded of every comment there is.
     *
     * @return list<never>
     */
    private function noteReminded(): array
    {
        $this->unremindedIds = [];

        return [];
    }

    /**
     * Keeps only the comments an answer is still due to.
     */
    private function forgetAnswered(): void
    {
        $waiting = Comment::query()->whereKey($this->waitingIds)->get()->filter(CommentTalks::awaitsAnswer(...));

        $this->waitingIds = array_values(array_intersect($this->waitingIds, $waiting->modelKeys()));
        $this->unremindedIds = array_values(array_intersect($this->unremindedIds, $this->waitingIds));
    }
}
