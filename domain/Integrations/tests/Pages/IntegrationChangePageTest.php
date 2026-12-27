<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Integrations\Http\Pages\IntegrationChangePage;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationChangePage::class)]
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

    public function test_someone_else_does_not_find_it(): void
    {
        $change = $this->preparedChange();

        $this->withExceptionHandling()
            ->actingAs($this->newActor())
            ->get("/integrations/changes/{$change->id}")
            ->assertNotFound();
    }
}
