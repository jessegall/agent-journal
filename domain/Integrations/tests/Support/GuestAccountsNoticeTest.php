<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\JournalLinks\GuestAccountsNotice;
use Domain\JournalLinks\Data\GuestVisitData;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\JournalLinks\Support\GuestAdmitter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestAccountsNotice::class)]
#[RequiresOptionalDomain(JournalLinksDomain::class)]
final class GuestAccountsNoticeTest extends EngineTestCase
{
    use SeedsChatAccounts;

    public function test_it_names_the_accounts_that_are_no_longer_on_by_themselves(): void
    {
        $this->seedAda();
        $alone = $this->chatOf($this->ada);
        $shared = $this->chatOf($this->ada, $this->bob);
        $notice = $this->app->make(GuestAccountsNotice::class);

        $this->assertSame([], $notice->noticesFor($alone));
        $this->assertCount(1, $notice->noticesFor($shared));
    }

    public function test_it_names_them_as_soon_as_the_first_guest_of_the_journal_joined(): void
    {
        $this->seedAda();
        $chat = $this->chatOf($this->ada);
        $admitter = $this->app->make(GuestAdmitter::class);
        $notice = $this->app->make(GuestAccountsNotice::class);
        $this->assertSame([], $notice->noticesFor($chat));

        $visit = $this->seedAsCommand(fn (): GuestVisitData => $admitter->visitFor(
            $chat,
            $this->ada->actorId(),
            false,
            hash('sha256', 'session'),
        )->get());
        $admitter->enter($chat, $visit);

        $this->assertCount(1, $notice->noticesFor($chat));
    }
}
