<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ActivateProfiles;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;
use Domain\Profiles\Support\ProfileProposal;

/**
 * The owner activates a proposal: every profile in it is resolved and checked, and only when all pass does each
 * become its profile's next immutable revision, reaching only starts made after it.
 *
 * @extends ProfileCommand<ProfileActivation>
 */
#[HandledBy(ActivateProfilesHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class ActivateProfilesCommand extends ProfileCommand
{
    public function __construct(
        public ProfileProposal $proposal,
        public DraftExpectation $drafts = new DraftExpectation(),
    ) {}
}
