<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\DefineSequence;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\SequenceCommand;

/**
 * Stores a new sequence with its name and steps, of a project or Global by its owner key; answers its id.
 *
 * @extends SequenceCommand<RecordIdentity>
 */
#[HandledBy(DefineSequenceHandler::class)]
#[Authorize(SequencePolicy::class, AccessType::Create)]
final readonly class DefineSequenceCommand extends SequenceCommand implements ProjectTarget
{
    /**
     * @param  list<SequenceStepData>  $steps
     */
    public function __construct(
        public string $name,
        public array $steps,
        public string $ownerKey,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::fromKey($this->ownerKey);
    }
}
