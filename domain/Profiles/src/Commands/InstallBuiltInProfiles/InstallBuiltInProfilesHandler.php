<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\InstallBuiltInProfiles;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use Domain\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Support\ConfiguredProfileProposal;
use Generator;

/**
 * Activates the built-in profiles with the project's proposal the same way an owner's activation does; an unchanged
 * definition adds no revision.
 *
 * @deprecated
 */
final readonly class InstallBuiltInProfilesHandler extends ProfileCommandHandler
{
    use InteractsWithBus;

    public function __construct(private ConfiguredProfileProposal $profiles) {}

    /**
     * @return Generator<int, ApplyProfileProposalCommand, ProfileActivation, ProfileActivation>
     */
    public function handle(InstallBuiltInProfilesCommand $command): Generator
    {
        $proposal = $this->profiles->proposal();

        return yield from $this->childResult(new ApplyProfileProposalCommand($proposal));
    }
}
