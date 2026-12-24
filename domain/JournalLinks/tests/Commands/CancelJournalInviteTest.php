<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\CancelJournalInvite\CancelJournalInviteCommand;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Events\JournalInviteCancelled;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CancelJournalInviteCommand::class)]
final class CancelJournalInviteTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_cancelled_invite_works_no_longer(): void
    {
        $invite = $this->invite($this->actor());

        $this->recordEvents();

        $this->dispatch(new CancelJournalInviteCommand($invite->id));

        $this->assertEquals(new Some(InviteRefusal::Cancelled), $invite->refresh()->refusal());
        $this->assertRaised(JournalInviteCancelled::class);
    }

    public function test_a_used_invite_is_not_cancelled_any_more(): void
    {
        $user = $this->actor();
        $invite = $this->invite($user);

        $link = $this->hostLink($user);

        $this->seedAsCommand(static fn () => $invite->assignJournalLink($link));

        $this->assertThrows(
            fn () => $this->dispatch(new CancelJournalInviteCommand($invite->id)),
            JournalLinkRefused::class,
        );
    }
}
