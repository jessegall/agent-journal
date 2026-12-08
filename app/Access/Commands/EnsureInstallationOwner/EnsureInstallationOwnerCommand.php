<?php

declare(strict_types=1);

namespace App\Access\Commands\EnsureInstallationOwner;

use App\Access\AccessCommand;
use App\Access\Data\InstallationOwnerResult;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Enums\CommandEntry;
use SensitiveParameter;

/**
 * The installation makes its owner account from the configured email, the password and the owner's name, or sets the
 * password on the owner it has, and gives the owner its default inbox when it has none; run as the journal. The inbox
 * provision reads existing memberships when the owner's inbox has no address yet.
 *
 * @extends AccessCommand<InstallationOwnerResult>
 */
#[ReadsOneSnapshot]
#[HandledBy(EnsureInstallationOwnerHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'installation owner')]
final readonly class EnsureInstallationOwnerCommand extends AccessCommand
{
    public function __construct(
        public string $email,
        #[SensitiveParameter]
        public string $password,
        public string $name,
    ) {}
}
