<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Cards;

use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Http\IntegrationChangeCard;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationChangeCard::class)]
final class IntegrationChangeCardTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_it_waits_as_a_card_in_the_chat_of_its_agent(): void
    {
        $change = $this->preparedChange();

        $this->get("/chats/{$this->chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.title', $change->title)
            ->where('entries.items.0.card.decision.allow.label', __('integrations.change.allow'))
            ->where('entries.items.0.card.status', RecordCardStatus::Waiting->value)
            ->where('entries.items.0.card.href', route('integrations.changes.show', $change->id)));
    }
}
