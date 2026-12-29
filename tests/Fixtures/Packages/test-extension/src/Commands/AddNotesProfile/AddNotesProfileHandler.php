<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AddNotesProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Data\NotesProfileData;
use Domain\TestExtension\Profiles\NotesProfile;

#[Handles(AddNotesProfileCommand::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class AddNotesProfileHandler extends CommandHandler
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Creates the profile with the driver, the model and the effort of the other one.
     */
    public function handle(NotesProfileData $data): void
    {
        $like = $this->profiles->findOrFailById($data->profile);

        $profile = new NotesProfile($like);

        $this->profiles->create([
            'name' => $profile->name(),
            'driver' => $like->driver,
            'model' => $like->model,
            'brief' => $profile->brief(),
            'effort' => $like->effort,
            'access' => $profile->access(),
        ]);
    }
}
