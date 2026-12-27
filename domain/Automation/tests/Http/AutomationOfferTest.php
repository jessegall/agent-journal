<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Http;

use Domain\Automation\Http\AutomationOffer;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AutomationOffer::class)]
final class AutomationOfferTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_chat_offers_to_make_an_automation_of_words(): void
    {
        $writer = $this->actor();
        $chat = $this->openInbox('Talk', [$writer]);

        $offers = $this->get("/chats/{$chat->id}")->inertiaProps('wordsOffers');
        $offer = array_find($offers, static fn (array $each): bool => $each['component']['owner'] === 'Automation');

        $this->assertSame('components/chat/AutomationOffer', $offer['component']['path']);
        $this->assertSame("inbox:{$chat->id}", $offer['place']);
        $this->assertStringContainsString('CreateAutomationDraftCommand', $offer['createHref']);
        $this->assertSame(['every', 'when'], $offer['openings']);
        $this->assertSame(80, $offer['phraseLimit']);
        $this->assertSame($writer->actorId(), $offer['speakers'][0]['value']);
    }
}
