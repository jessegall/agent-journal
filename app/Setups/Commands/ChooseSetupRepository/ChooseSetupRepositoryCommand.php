<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupRepository;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner chose a GitHub repository on the setup's repository step: it is cloned into a new project and the run
 * moves on to the connected projects, where the project shows once the clone is ready.
 *
 * @extends SetupCommand<null>
 */
#[HandledBy(ChooseSetupRepositoryHandler::class)]
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class ChooseSetupRepositoryCommand extends SetupCommand
{
    public const string SELECTED = 'chosen';

    public function __construct(
        public string $runId,
        public string $repositoryId,
        public int $revision,
        public string $fullName,
    ) {}
}
