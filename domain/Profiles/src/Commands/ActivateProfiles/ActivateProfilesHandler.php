<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ActivateProfiles;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use Domain\Profiles\Data\ProfileActivation;
use Generator;

/**
 * The owner's activation applies the proposal with the owner as the author of every new revision.
 */
final readonly class ActivateProfilesHandler implements CommandHandler
{
    /**
     * @return Generator<int, ApplyProfileProposalCommand, ProfileActivation, ProfileActivation>
     */
    public function handle(ActivateProfilesCommand $command): Generator
    {
        return yield from Child::result(new ApplyProfileProposalCommand($command->proposal, $command->drafts));
    }
}
