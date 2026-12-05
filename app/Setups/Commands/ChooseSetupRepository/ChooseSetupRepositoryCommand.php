<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupRepository;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * The owner chose a GitHub repository on the setup's repository step: it is cloned into a new project and the run
 * moves on to the connected projects, where the project shows once the clone is ready.
 *
 * @extends Command<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class ChooseSetupRepositoryCommand extends Command
{
    public const string CHOSEN = 'chosen';

    public function __construct(
        public string $runId,
        public int $revision,
        public string $repositoryId,
        public string $fullName,
    ) {}
}
