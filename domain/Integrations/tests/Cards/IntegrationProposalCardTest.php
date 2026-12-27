<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Cards;

use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Http\IntegrationProposalCard;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationProposalCard::class)]
final class IntegrationProposalCardTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_it_waits_as_a_card_in_the_chat_until_it_is_refused_there(): void
    {
        $proposal = $this->proposal();
        $chat = "/chats/{$this->chatId}";

        $page = $this->get($chat)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.title', 'Weather')
            ->where('entries.items.0.card.status', RecordCardStatus::Waiting->value)
            ->where('entries.items.0.card.href', route('integrations.proposals.show', $proposal->id)));

        $this->post($page->inertiaProps('entries.items.0.card.decision.refuse.href'))->assertSessionHasNoErrors();

        $this->get(route('integrations.proposals.show', $proposal->id))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('decision.refuse', null));
    }
}
