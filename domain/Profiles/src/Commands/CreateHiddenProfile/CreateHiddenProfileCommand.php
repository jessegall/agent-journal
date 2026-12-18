<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateHiddenProfile;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Creates the hidden profile of a key, or gives the one there is these values. A hidden profile is one the journal uses
 * itself: no list offers it and nobody changes it by hand.
 *
 * @extends ProfileCommand<ProfileResource>
 */
final readonly class CreateHiddenProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $key, public CreateProfileData $data) {}
}
