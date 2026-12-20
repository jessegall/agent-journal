<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Http\Pages\IntegrationChangePage;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(IntegrationChangePage::class)]
final class IntegrationChangePageTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_the_owner_sees_exactly_what_is_sent_and_allows_it_with_the_button(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);

        $change = $this->preparedChange();

        $page = $this->get("/integrations/changes/{$change->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', $change->title)
            ->where('decision.allow.label', __('integrations.change.allow')));

        $content = json_encode($page->inertiaProps('decision'), JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('Gent', $content);
        $this->assertStringContainsString('POST https:\/\/api.weather.example', $content);
        $this->assertStringNotContainsString(self::WEATHER_KEY, $content);

        $this->post($page->inertiaProps('decision.allow.href'))->assertSessionHasNoErrors();

        Http::assertSentCount(1);
    }

    public function test_someone_else_sees_no_buttons(): void
    {
        $change = $this->preparedChange();

        $this->actingAs($this->newActor())
            ->get("/integrations/changes/{$change->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.title', $change->title)
                ->where('decision.allow', null));
    }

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
