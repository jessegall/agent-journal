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
 * Changes a profile. What its agents may use of other parts of the journal stays, unless the user changes it on the page.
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
     * @param  bool  $changesGrants
     * @param  Option<string>  $reason  why an agent needs the addresses in it, for the user who decides about them
     */
    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public UpdateProfileData $data,
        public bool $changesGrants = false,
        public Option $reason = new None(),
    ) {}
}
