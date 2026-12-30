<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Http\Contracts\DnsHostResolver;
use Domain\Integrations\Jobs\FindServiceIcons;
use Domain\Integrations\Models\ServiceIcon;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(FindServiceIcons::class)]
final class FindServiceIconsTest extends EngineTestCase
{
    use SeedsServices;

    /**
     * The start of an image in PNG.
     */
    private const string PNG = "\x89PNG\r\n\x1a\ngithub";

    public function test_a_service_shows_its_own_icon_on_every_page_and_no_page_contacts_it(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());

        Http::fake([
            'https://api.weather.example/favicon.ico' => Http::response('GIF89a sun'),
            '*' => Http::response('', 404),
        ]);

        $this->findIcons();
        $this->findIcons();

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

        $this->findIcons();

        Http::assertSentCount($requests);
    }

    public function test_a_provider_is_looked_at_once_its_icon_reaches_every_page_and_a_failure_leaves_the_drawing(): void
    {
        $this->actor();

        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'github.com' => ['93.184.215.14'],
            'gitlab.com' => ['93.184.215.14'],
            'sentry.io' => ['93.184.215.14'],
        ]));

        Http::fake([
            'https://gitlab.com/favicon.ico' => Http::response(self::PNG),
            'https://sentry.io/favicon.ico' => Http::response('<svg onload="run()"></svg>'),
            '*' => Http::response('', 500),
        ]);

        $this->findIcons();
        $this->findIcons();

        $requests = count(Http::recorded());
        $icon = ServiceIcon::query()->shownFor(['github.com', 'gitlab.com', 'sentry.io'])->limit(3)->get()->sole();

        $this->findIcons();

        $this->get(route('integrations.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('providerIcons', ['gitlab' => route('integrations.icons.show', $icon->id, false)]));

        Http::assertSentCount($requests);
        Http::assertNotSent(static fn (Request $request): bool => str_contains($request->url(), 'github.com'));

        $this->travel(2)->days();

        $this->findIcons();
        $this->findIcons();

        Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://sentry.io');
        $this->assertGreaterThan($requests, count(Http::recorded()));
        $this->assertSame($icon->id, ServiceIcon::query()->shownFor(['gitlab.com'])->limit(1)->get()->sole()->id);
    }

    /**
     * Runs one round of the job.
     */
    private function findIcons(): void
    {
        $this->app->call([new FindServiceIcons(), 'handle']);
    }
}
