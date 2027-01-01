<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Skills\Models\Skill;
use Override;

/**
 * A skill was deleted.
 */
final readonly class SkillDeleted implements RecordDeletedEvent, SkillEvent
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Skill::class, $this->skillId);
    }
}
