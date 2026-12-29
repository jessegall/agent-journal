<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\AddNotesProfile;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Data\AddNotesProfileData;

/**
 * Creates a profile for agents that work with the notes, from another profile.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class AddNotesProfileCommand extends Command
{
    public function __construct(public AddNotesProfileData $data) {}
}
