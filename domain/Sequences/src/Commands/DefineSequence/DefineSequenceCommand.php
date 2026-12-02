<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\DefineSequence;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Projects\Contracts\ProjectCommand;
use App\Projects\Data\ProjectOwner;
use App\Support\Command;
use Domain\Sequences\Data\SequenceStep;
use Domain\Sequences\Policies\SequencePolicy;

/**
 * Stores a new sequence with its name and steps, of a project or Global by its owner key; answers its id.
 *
 * @extends Command<string>
 */
#[Authorize(SequencePolicy::class, AccessType::Create)]
final readonly class DefineSequenceCommand extends Command implements ProjectCommand
{
    /**
     * @param  list<SequenceStep>  $steps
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
