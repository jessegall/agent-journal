<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileProposal;

use App\Bus\Attributes\HandledBy;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\ProfileCommand;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;

/**
 * Makes each profile of a checked proposal its next revision, with the actor of the action as its author; only an
 * activation or the install of the built-in profiles runs it.
 *
 * @extends ProfileCommand<ProfileActivation>
 */
#[HandledBy(ApplyProfileProposalHandler::class)]
final readonly class ApplyProfileProposalCommand extends ProfileCommand
{
    public function __construct(
        public ProfileProposal $proposal,
        public DraftExpectation $drafts = new DraftExpectation(),
    ) {}

    /**
     * The keys of the profiles the proposal changes: the one its settings amend, or each it proposes.
     *
     * @return list<string>
     */
    public function profileKeys(): array
    {
        $settings = $this->proposal->settings;

        if ($settings !== null) {
            return [$settings->profile->key];
        }

        return array_map(static fn (ProposedProfile $profile) => $profile->key->key, $this->proposal->profiles);
    }
}
