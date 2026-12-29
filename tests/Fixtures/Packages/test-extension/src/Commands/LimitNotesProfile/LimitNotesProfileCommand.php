<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\LimitNotesProfile;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Data\NotesProfileData;

/**
 * Makes a profile one whose agents change no file.
 *
 * @extends Command<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class LimitNotesProfileCommand extends Command
{
    public function __construct(public NotesProfileData $data) {}
}
