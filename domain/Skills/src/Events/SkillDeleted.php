<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * A skill was deleted.
 */
final readonly class SkillDeleted implements SkillEvent
{
    /**
     * @param  string  $skillId
     * @param  int  $number
     * @param  list<string>  $waitingActorIds
     */
    public function __construct(
        public string $skillId,
        public int $number,
        public array $waitingActorIds = [],
    ) {}
}
