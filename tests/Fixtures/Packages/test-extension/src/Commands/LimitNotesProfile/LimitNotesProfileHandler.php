<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\LimitNotesProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Data\NotesProfileData;

#[Handles(LimitNotesProfileCommand::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class LimitNotesProfileHandler extends CommandHandler
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Gives the profile the access of a reader.
     */
    public function handle(NotesProfileData $data): void
    {
        $this->profiles->update($data->profile, ['access' => ['onlyReads' => true]]);
    }
}
