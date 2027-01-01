<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\ImageFilters;
use Illuminate\Validation\ValidationException;

#[Handles(CreateProfileCommand::class)]
final readonly class CreateProfileHandler extends CommandHandler
{
    public function __construct(private ToolkitsApi $toolkits) {}

    /**
     * Creates the profile with the next number, and requests the addresses it may not reach yet.
     */
    public function handle(CreateProfileCommand $command, Actor $actor, CreateProfileData $data): Profile
    {
        if (is_string($data->toolkitImageId) && filled($data->toolkitImageId)) {
            $filters = ImageFilters::all()->only($data->toolkitImageId);

            if (! $this->toolkits->exists($filters)) {
                throw ValidationException::withMessages(['toolkitImageId' => __('core.policy.choice_gone')]);
            }
        }

        $profile = Profile::create($actor, $data);

        $profile->requestAddresses($actor, $data, $command->reason);

        return $profile;
    }
}
