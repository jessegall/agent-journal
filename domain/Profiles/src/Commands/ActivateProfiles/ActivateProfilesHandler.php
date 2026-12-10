<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ActivateProfiles;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use Domain\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ProfileActivation;
use Generator;

/**
 * The owner's activation applies the proposal with the owner as the author of every new revision.
 *
 * @deprecated
 */
final readonly class ActivateProfilesHandler extends ProfileCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, ApplyProfileProposalCommand, ProfileActivation, ProfileActivation>
     */
    public function handle(ActivateProfilesCommand $command): Generator
    {
        return yield from $this->childResult(new ApplyProfileProposalCommand($command->proposal, $command->drafts));
    }
}
