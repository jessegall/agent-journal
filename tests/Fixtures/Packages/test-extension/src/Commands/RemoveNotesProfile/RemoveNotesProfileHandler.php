<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\RemoveNotesProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Data\NotesProfileData;

#[Handles(RemoveNotesProfileCommand::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class RemoveNotesProfileHandler extends CommandHandler
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Deletes the profile.
     */
    public function handle(NotesProfileData $data): void
    {
        $this->profiles->delete($data->profile);
    }
}
