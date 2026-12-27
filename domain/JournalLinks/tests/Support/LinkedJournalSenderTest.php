<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Support\LinkedJournalSender;
use Domain\JournalLinks\Support\LinkSecret;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkedJournalSender::class)]
final class LinkedJournalSenderTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsJournalLinks;

    public function test_a_linked_journal_is_known_by_the_key_of_the_link_its_address_names(): void
    {
        $key = LinkSecret::make();
        $link = $this->hostLink($this->actor(), $key);
        $address = "/journal-links/{$link->id}/files";

        $this->signOut();

        $this->withToken($key)->get('/sender', ['X-Forwarded-Uri' => $address])->assertNoContent();
        $this->withToken($key)->get('/sender', ['X-Forwarded-Uri' => '/chats'])->assertUnauthorized();
        $this->withToken(LinkSecret::make())->get('/sender', ['X-Forwarded-Uri' => $address])->assertUnauthorized();
    }
}
