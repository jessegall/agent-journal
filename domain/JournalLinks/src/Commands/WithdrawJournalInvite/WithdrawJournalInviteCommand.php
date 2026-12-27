<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\WithdrawJournalInvite;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalInviteCommand;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Resources\JournalInviteResource;

/**
 * Closes an invite nobody used yet, so its link opens nothing any more.
 *
 * @extends JournalInviteCommand<JournalInviteResource>
 */
#[PageCommand]
#[Policy(JournalInvite::class, Authorize::Delete)]
final readonly class WithdrawJournalInviteCommand extends JournalInviteCommand
{
    public function __construct(
        #[Target(JournalInvite::class)]
        public string $inviteId,
    ) {}
}
