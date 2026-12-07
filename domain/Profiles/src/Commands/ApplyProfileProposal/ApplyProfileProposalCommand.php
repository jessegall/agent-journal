<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileProposal;

use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\ProfileCommand;
use Domain\Profiles\Support\ProfileProposal;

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
        public DraftExpectation $drafts = new DraftExpectation(),
    ) {}
}
