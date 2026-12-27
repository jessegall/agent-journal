<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Jobs\FindServiceIcons;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FindServiceIcons::class)]
final class FindServiceIconsTest extends EngineTestCase
{
    use SeedsServices;

    public function test_a_service_shows_its_own_icon_on_every_page_and_no_page_contacts_it(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());

        Http::fake([
            'https://api.weather.example/favicon.ico' => Http::response('GIF89a sun'),
            '*' => Http::response('', 404),
        ]);

        $this->app->call([new FindServiceIcons(), 'handle']);

        $requests = count(Http::recorded());
        $image = $account->refresh()->image()->get();

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.image', $image));
        $this->get(route('integrations.show', $account->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.image', $image));

        $this->get($image)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/gif')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertContent('GIF89a sun');

        $this->app->call([new FindServiceIcons(), 'handle']);

        Http::assertSentCount($requests);
    }
}
