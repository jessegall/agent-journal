<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\EnsureInstallationOwner;

use App\Deprecated\Access\AccessCommand;
use App\Deprecated\Access\Data\InstallationOwnerResult;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use SensitiveParameter;

/**
 * The installation makes its owner account from the configured email, the password and the owner's name, or sets the
 * password on the owner it has, and gives the owner its default inbox when it has none; run as the journal. The inbox
 * provision reads existing memberships when the owner's inbox has no address yet.
 *
 * @extends AccessCommand<InstallationOwnerResult>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class EnsureInstallationOwnerCommand extends AccessCommand
{
    public function __construct(
        public string $email,
        #[SensitiveParameter]
        public string $password,
        public string $name,
    ) {}
}
