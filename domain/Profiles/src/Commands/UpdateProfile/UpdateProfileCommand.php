<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\UpdateProfile;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Changes a profile. Only a user changes what its agents may use of other parts of the journal.
 *
 * @extends ProfileCommand<ProfileResource>
 */
#[PageCommand]
#[Policy(Profile::class, Authorize::Update)]
final readonly class UpdateProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $profileId
     * @param  UpdateProfileData  $data
     * @param  Option<string>  $reason  why an agent needs the addresses in it, for the user who decides about them
     * @param  Option<string>  $addSkill  the id of a skill its agents get
     * @param  Option<string>  $removeSkill  the id of a skill its agents no longer get
     */
    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public UpdateProfileData $data,
        public Option $reason = new None(),
        public Option $addSkill = new None(),
        public Option $removeSkill = new None(),
    ) {}
}
