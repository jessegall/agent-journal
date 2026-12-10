<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\DefineSequence;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\SequenceCommand;

/**
 * Stores a new sequence with its name and steps, of a project or Global by its owner key; answers its id.
 *
 * @extends SequenceCommand<RecordIdentity>
 *
 * @deprecated
 */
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
