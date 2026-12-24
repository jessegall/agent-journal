<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Events\JournalInviteWithdrawn;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(WithdrawJournalInviteCommand::class)]
final class WithdrawJournalInviteTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_withdrawn_invite_works_no_longer(): void
    {
        $invite = $this->invite($this->actor());

        $this->recordEvents();

        $this->dispatch(new WithdrawJournalInviteCommand($invite->id));

        $this->assertEquals(new Some(InviteRefusal::Withdrawn), $invite->refresh()->refusal());
        $this->assertRaised(JournalInviteWithdrawn::class);
    }

    public function test_a_used_invite_is_not_withdrawn_any_more(): void
    {
        $user = $this->actor();
        $invite = $this->invite($user);

        $link = $this->hostLink($user);

        $this->seedAsCommand(static fn () => $invite->useFor($link));

        $this->assertThrows(
            fn () => $this->dispatch(new WithdrawJournalInviteCommand($invite->id)),
            JournalLinkRefused::class,
        );
    }
}
