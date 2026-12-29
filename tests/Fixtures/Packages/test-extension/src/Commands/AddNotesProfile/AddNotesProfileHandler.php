<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AddNotesProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Data\AddNotesProfileData;
use Domain\TestExtension\Profiles\NotesProfile;

#[Handles(AddNotesProfileCommand::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class AddNotesProfileHandler extends CommandHandler
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Creates the profile with the driver, the model and the effort of the other one.
     */
    public function handle(AddNotesProfileData $data): void
    {
        $like = $this->profiles->findOrFailById($data->profile);

        $this->profiles->create(new NotesProfile($like), $like->driver, $like->model, $like->effort);
    }
}
