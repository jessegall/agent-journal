<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Models;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Dto\HeardJournal;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(JournalLink::class)]
final class JournalLinkTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_link_is_opened_by_its_own_key_alone(): void
    {
        $user = $this->actor();
        $key = LinkSecret::make();
        $link = $this->hostLink($user, $key);
        $other = $this->hostLink($user);

        $this->assertTrue($link->isOpenedBy($key));
        $this->assertFalse($other->isOpenedBy($key));
        $this->assertFalse($link->isOpenedBy(''));
        $this->assertStringNotContainsString($key, $link->toJson());
    }

    public function test_a_journal_that_was_away_is_back_when_it_is_heard(): void
    {
        $link = $this->hostLink($this->actor());

        $link->state = JournalLinkState::Away;

        $heard = new HeardJournal('Journal of Grace', ['message.written'], 4);

        $this->seedAsCommand(static fn () => $link->hear($heard));

        $link->refresh();

        $this->assertSame(JournalLinkState::Active, $link->state);
        $this->assertSame('Journal of Grace', $link->journal_name);
        $this->assertSame(['message.written'], $link->known_kinds);
        $this->assertSame(4, $link->received_number);
    }

    public function test_an_ended_link_never_opens_again(): void
    {
        $link = $this->hostLink($this->actor());

        $link->state = JournalLinkState::Ended;

        $this->assertTrue($link->hasEnded());
        $this->assertThrows(fn () => $link->hear(new HeardJournal('Journal of Ada', [], 0)), JournalLinkRefused::class);
    }

    public function test_a_link_outlives_its_chat_and_is_ended_then(): void
    {
        $link = $this->hostLink($this->actor());

        $this->assertFalse($link->hasEnded());

        $this->domain(InboxesApi::class)->delete($link->inbox_id->get());

        $this->assertTrue($link->refresh()->hasEnded());
    }
}
