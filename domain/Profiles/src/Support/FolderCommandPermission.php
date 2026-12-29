<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ChecksFolderCommand;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * Applies the current profile's shell rules to a command in a folder on the user's machine.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class FolderCommandPermission implements ChecksFolderCommand
{
    public function __construct(private CommandRules $commands) {}

    #[Override]
    public function refusalOf(string $actorId, string $command): Option
    {
        return $this->commands->refusalOf($actorId, $command);
    }
}
