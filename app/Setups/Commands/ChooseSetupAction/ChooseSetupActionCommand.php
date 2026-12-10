<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupAction;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner makes one of the choices of the step their run is at, which moves the run to the step it leads to.
 *
 * @extends SetupCommand<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Update)]
final readonly class ChooseSetupActionCommand extends SetupCommand
{
    public function __construct(
        public string $runId,
        public int $revision,
        public string $choice,
    ) {}
}
