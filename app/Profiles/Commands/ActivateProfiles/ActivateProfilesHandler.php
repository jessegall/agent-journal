<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ActivateProfiles;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use App\Profiles\Data\ProfileActivation;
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
        return (yield from Child::run(new ApplyProfileProposalCommand($command->proposal, $command->drafts)))->get();
    }
}
