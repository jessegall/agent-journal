<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CreateJournalInvite;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\JournalLinks\Commands\JournalInviteCommand;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Data\MadeInviteData;

/**
 * Makes an invite that opens one chat with one other journal, once, and gives its link back this one time.
 *
 * @extends JournalInviteCommand<MadeInviteData>
 */
#[InternalCommand]
final readonly class CreateJournalInviteCommand extends JournalInviteCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateJournalInviteData $data,
    ) {}
}
