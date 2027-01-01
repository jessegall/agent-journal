<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Goals\Priority;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\GoalSource;

/**
 * One piece of work a source can give an agent, as it stood when it was offered.
 */
final class GoalOffer extends JournalDto
{
    /**
     * @param  class-string<GoalSource>  $source
     * @param  RecordReference  $record
     * @param  string  $actorId
     * @param  string  $giverActorId  who gave the work, or else who made it
     * @param  int  $holderRevision  how often its holder changed when it was offered
     * @param  int  $priority  the priority that counts
     * @param  bool  $isAssigned  whether the agent already has it
     * @param  bool  $isOrdered  whether it has a place in an order, such as that of a plan
     */
    public function __construct(
        public readonly string $source,
        public readonly RecordReference $record,
        public readonly string $actorId,
        public readonly string $giverActorId,
        public readonly int $holderRevision,
        public readonly int $priority,
        public readonly bool $isAssigned,
        public readonly bool $isOrdered,
    ) {}

    /**
     * Whether the source may offer it to the agent: under its own name, for that agent, at a priority of the scale.
     */
    public function isProperFor(GoalSource $source, string $actorId): bool
    {
        return $this->actorId === $actorId
            && $this->source === $source::class
            && $this->priority >= Priority::LOWEST
            && $this->priority <= Priority::PRIORITY_MAX;
    }

    /**
     * Whether it offers the same record with the same holder as then.
     */
    public function isSameAs(self $other): bool
    {
        return $this->record->equals($other->record) && $this->holderRevision === $other->holderRevision;
    }

    /**
     * The offers in the order they are to be done: critical first, then ordered work, then by priority, assigned first.
     *
     * @param  list<self>  $offers
     * @return list<self>
     */
    public static function inOrder(array $offers): array
    {
        usort($offers, static fn (self $one, self $other): int => $one->rank() <=> $other->rank());

        return $offers;
    }

    /**
     * Its place among offers, the lower first.
     *
     * @return array{int, int, int, string, string}
     */
    private function rank(): array
    {
        $isPressing = $this->priority >= Priority::Critical->value;

        $tier = match (true) {
            $isPressing => 0,
            $this->isOrdered => 1,
            default => 2,
        };

        $score = match ($tier) {
            1 => 0,
            default => -$this->priority,
        };

        return [$tier, $score, (int) ! $this->isAssigned, $this->record->type, $this->record->id];
    }
}
