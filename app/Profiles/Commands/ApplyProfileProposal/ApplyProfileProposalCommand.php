<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ApplyProfileProposal;

use App\Profiles\Data\ProfileActivation;
use App\Profiles\Dtos\DraftExpectations;
use App\Profiles\ProfileCommand;
use App\Profiles\ProfileProposal;

/**
 * Makes each profile of a checked proposal its next revision, with the actor of the action as its author; only an
 * activation or the install of the built-in profiles runs it.
 *
 * @extends ProfileCommand<ProfileActivation>
 */
final readonly class ApplyProfileProposalCommand extends ProfileCommand
{
    public function __construct(
        public ProfileProposal $proposal,
        public DraftExpectations $drafts = new DraftExpectations(),
    ) {}
}
