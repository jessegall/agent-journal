<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Questions\Enums\QuestionStatus;

/**
 * A question changed.
 */
final readonly class QuestionUpdated implements QuestionEvent
{
    /**
     * The actor whose question it is and the agent above it.
     *
     * @var list<string>
     */
    public array $askerAndParentIds;

    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is
     * @param  QuestionStatus  $status
     * @param  string  $changedByActorId
     * @param  bool  $wasOpen  whether it waited for an answer before this change
     * @param  bool  $isReworded  whether its title or context changed
     * @param  Option<string>  $parentActorId  the agent above the one that asked
     * @param  Option<string>  $reason  why it was cancelled
     */
    public function __construct(
        public string $questionId,
        public int $number,
        public string $actorId,
        public QuestionStatus $status,
        public string $changedByActorId,
        public bool $wasOpen,
        public bool $isReworded,
        public Option $parentActorId = new None(),
        public Option $reason = new None(),
    ) {
        $this->askerAndParentIds = [$actorId, ...$parentActorId];
    }
}
