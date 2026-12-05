<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupFolder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Setups\Policies\SetupsPolicy;

/**
 * On a journal on the owner's machine, the owner chose one of its folders as a project from the setup's folder step:
 * the folder is asked for and the run moves on to the connected projects.
 *
 * @extends Command<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Edit)]
final readonly class ChooseSetupFolderCommand extends Command
{
    public const string CHOSEN = 'chosen';

    public function __construct(
        public string $runId,
        public int $revision,
        public string $path,
    ) {}
}
