<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\AcceptJournalInvite;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalInviteCommand;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\AcceptResponseData;
use Domain\JournalLinks\Models\JournalInvite;

/**
 * Uses an invite up for the journal that has its code: makes the chat, the link and the members from there. The invite
 * is locked, so of two journals at once one gets it.
 *
 * @extends JournalInviteCommand<AcceptResponseData>
 */
#[Atomic]
#[InternalCommand]
final readonly class AcceptJournalInviteCommand extends JournalInviteCommand
{
    public function __construct(
        #[Target(JournalInvite::class)]
        public string $inviteId,
        public AcceptRequestData $data,
    ) {}
}
