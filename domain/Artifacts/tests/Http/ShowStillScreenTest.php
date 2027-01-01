<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use ArrayObject;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Events\ArtifactScreensRemade;
use Domain\Artifacts\Http\Controllers\ShowStillScreenController;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowStillScreenController::class)]
final class ShowStillScreenTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShowsScreens;

    private const array FRAMED = [
        'Sec-Fetch-Dest' => 'iframe',
        'Sec-Fetch-Site' => 'same-origin',
    ];

    private const string POLICY = "sandbox; default-src 'none'; style-src 'unsafe-inline'; font-src data:; "
        ."base-uri 'none'; form-action 'none'; frame-ancestors 'self'";

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();

        $this->withExceptionHandling();
    }

    public function test_our_frame_gets_exactly_the_kept_bytes_behind_the_second_wall(): void
    {
        [, , $screen] = $this->publishedScreen();

        $response = $this->open($screen->id)->assertOk();

        $kept = $this->app->make(ArtifactDisk::class)->read($screen->file_digest->get());

        $this->assertSame($kept, $response->getContent());
        $this->assertWalled($response);
    }

    public function test_only_a_frame_of_our_own_page_gets_the_screen(): void
    {
        [, $id, $screen] = $this->publishedScreen();

        foreach (['iframe', 'document', 'frame', 'embed', 'object', 'image', 'script', 'empty', null] as $destination) {
            foreach (['same-origin', 'same-site', 'cross-site', 'none', null] as $site) {
                $headers = array_filter([
                    'Sec-Fetch-Dest' => $destination,
                    'Sec-Fetch-Site' => $site,
                ]);

                $pair = "{$destination} from {$site}";

                $this->flushHeaders();

                $response = $this->get("/artifact-screens/{$screen->id}", $headers);

                $this->assertWalled($response);

                if ($destination === 'document') {
                    $response->assertRedirect(route('artifacts.show', $id));

                    continue;
                }

                $expected = match (true) {
                    $destination !== 'iframe' => 'Not available',
                    $site !== 'same-origin' => 'Reload the page to see this screen',
                    default => 'Orders',
                };

                $this->assertStringContainsString($expected, (string) $response->getContent(), $pair);
                $this->assertSame($expected === 'Orders' ? 200 : 404, $response->getStatusCode(), $pair);
                $this->assertFalse($response->headers->has('Location'), $pair);
            }
        }
    }

    public function test_missing_and_signed_out_get_the_same_line_without_a_word_of_the_artifact(): void
    {
        [, , $screen] = $this->publishedScreen();

        $missing = $this->open(Str::lower((string) Str::ulid()));
        $unknown = $this->open('nothing-here');
        $deeper = $this->open("{$screen->id}/more");

        $this->actor();

        $this->open($screen->id)->assertOk();

        $this->signOut();

        $signedOut = $this->open($screen->id);

        foreach ([$missing, $unknown, $deeper, $signedOut] as $response) {
            $response->assertNotFound();

            $this->assertSame($missing->getContent(), $response->getContent());
            $this->assertFalse($response->headers->has('Location'));
            $this->assertWalled($response);
        }

        $this->assertStringNotContainsString('Payment', (string) $missing->getContent());
    }

    public function test_a_screen_that_is_gone_says_so(): void
    {
        $this->open(Str::lower((string) Str::ulid()))->assertNotFound()
            ->assertSee(__('artifacts.screen.gone'), false);
    }

    #[WritesRecords('a screen a lost worker gave back waits like this')]
    public function test_a_screen_given_back_by_a_lost_worker_says_the_server_is_busy(): void
    {
        [, , $screen] = $this->publishedScreen();

        ArtifactScreen::query()->whereKey($screen->id)->update([
            'state' => ScreenState::Waiting,
            'file_digest' => null,
            'times_given_back' => 1,
        ]);

        $this->open($screen->id)->assertOk()->assertSee(__('artifacts.screen.busy'), false);
    }

    public function test_a_fault_gives_the_fixed_line(): void
    {
        [, , $screen] = $this->publishedScreen();

        Storage::disk('artifacts')->deleteDirectory(substr($screen->file_digest->get(), 0, 2));

        $response = $this->open($screen->id)->assertNotFound();

        $this->assertStringContainsString('Not available', (string) $response->getContent());
        $this->assertWalled($response);
    }

    public function test_an_answer_made_before_the_address_is_reached_passes_the_wall_too(): void
    {
        [, , $screen] = $this->publishedScreen();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        try {
            $held = $this->open($screen->id);
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }

        $posted = $this->post("/artifact-screens/{$screen->id}", [], self::FRAMED);
        $bare = $this->get('/artifact-screens', self::FRAMED);

        foreach ([$held, $posted, $bare] as $response) {
            $response->assertNotFound();

            $this->assertStringContainsString('Not available', (string) $response->getContent());
            $this->assertWalled($response);
        }
    }

    public function test_the_screen_keeps_the_second_wall_on_an_address_without_one(): void
    {
        [, , $screen] = $this->publishedScreen();

        Route::middleware('web')->get('/unwalled/{screen}', ShowStillScreenController::class);

        $this->flushHeaders();

        $response = $this->get("/unwalled/{$screen->id}", self::FRAMED)->assertOk();

        $this->assertStringContainsString('Orders', (string) $response->getContent());
        $this->assertWalled($response);
    }

    #[TestWith([ScreenState::Unmade, null, 'Drawing screen…', true])]
    #[TestWith([ScreenState::Waiting, null, 'Drawing screen…', false])]
    #[TestWith([ScreenState::Shown, 'another number', 'Drawing screen…', true])]
    #[TestWith([ScreenState::NotShown, 'another number', 'Drawing screen…', true])]
    #[TestWith([ScreenState::NotShown, null, 'Couldn’t show this screen', false])]
    #[WritesRecords('a screen as a writer before an update, or one that gave up, leaves it')]
    public function test_the_number_is_compared_before_a_file_is_given(
        ScreenState $state,
        string|null $rules,
        string $line,
        bool $isMadeAnew,
    ): void {
        [, , $screen] = $this->publishedScreen();
        $queued = Queue::fake();

        ArtifactScreen::query()->whereKey($screen->id)->update([
            'state' => $state,
            'rules' => $rules,
            'file_digest' => $state === ScreenState::Shown ? $screen->file_digest->get() : null,
        ]);

        $first = $this->open($screen->id)->assertOk();
        $second = $this->open($screen->id)->assertOk();

        foreach ([$first, $second] as $response) {
            $this->assertStringContainsString($line, (string) $response->getContent());
            $this->assertStringNotContainsString('Orders', (string) $response->getContent());
            $this->assertWalled($response);
        }

        $queued->assertPushedTimes(MakeStillScreens::class, $isMadeAnew ? 1 : 0);
    }

    #[WritesRecords('a screen as a writer before an update leaves it')]
    public function test_a_screen_made_again_tells_the_open_page_and_not_the_publisher(): void
    {
        [$agent, $id, $screen] = $this->publishedScreen();

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        $held = $this->frameAddressOf($id);

        Queue::fake();

        $raised = $this->raisedOfScreens();

        $this->open($screen->id)->assertSee('Drawing screen…', false);

        $this->app->call([new MakeStillScreens($agent->actorId()), 'handle']);

        $this->assertSame([ArtifactScreensRemade::class], $raised->getArrayCopy());

        // The same words come out, and the open frame still has to ask anew.
        $this->assertNotSame($held, $this->frameAddressOf($id));

        $this->open($screen->id)->assertSee('Orders', false);
    }

    #[WritesRecords('a screen as a writer before an update leaves it')]
    public function test_a_screen_that_cannot_be_made_again_shows_why_and_tells_the_publisher_nothing(): void
    {
        [$agent, $id, $screen] = $this->publishedScreen();
        $reason = NotShownReason::cases()[0];

        $this->spoil = static fn (string $out): bool => (bool) File::put(
            $out.'/1.json',
            json_encode(['reason' => $reason->value]),
        );

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        Queue::fake();

        $raised = $this->raisedOfScreens();

        $this->open($screen->id);

        $this->app->call([new MakeStillScreens($agent->actorId()), 'handle']);

        $this->assertSame([ArtifactScreensRemade::class], $raised->getArrayCopy());

        $this->actor();

        $this->get(route('artifacts.show', $id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sheet.screen.frame', null)
            ->where('sheet.screen.line', __('artifacts.screen.not_shown_because', [
                'reason' => __("artifacts.not_shown.{$reason->value}"),
            ])));
    }

    #[WritesRecords('a screen as a writer before an update leaves it')]
    public function test_the_waiting_page_has_the_word_and_the_mode_and_runs_and_loads_nothing(): void
    {
        [, , $screen] = $this->publishedScreen();
        Queue::fake();

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        $page = (string) $this->open($screen->id)->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $page);
        $this->assertStringContainsString('@media (prefers-color-scheme: dark)', $page);
        $this->assertStringContainsString('<body class="waiting">', $page);
        $this->assertStringContainsString(__('artifacts.screen.getting_ready'), $page);
        $this->assertDoesNotMatchRegularExpression('/<script|<link|<img|url\(|@import|src=/i', $page);

        $this->signOut();

        $refused = (string) $this->open($screen->id)->getContent();

        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $refused);
        $this->assertStringContainsString('<body class="still">', $refused);
    }

    public function test_a_frame_is_no_page_to_go_back_to(): void
    {
        [, , $screen] = $this->publishedScreen();

        $this->open($screen->id)->assertOk();

        $this->assertStringNotContainsString('artifact-screens', (string) session()->previousUrl());
    }

    /**
     * The events about finished screens from now on.
     *
     * @return ArrayObject<int, class-string>
     */
    private function raisedOfScreens(): ArrayObject
    {
        $raised = new ArrayObject();

        foreach ([ArtifactScreensMade::class, ArtifactScreensRemade::class] as $event) {
            Event::listen($event, static fn (object $seen) => $raised->append($seen::class));
        }

        return $raised;
    }

    /**
     * The address the page of the artifact gives its frame.
     */
    private function frameAddressOf(string $artifactId): string
    {
        return $this->get(route('artifacts.show', $artifactId))->inertiaProps('sheet.screen.frame.address');
    }

    /**
     * The address as our own frame asks it.
     */
    private function open(string $path): TestResponse
    {
        $this->flushHeaders();

        return $this->get("/artifact-screens/{$path}", self::FRAMED);
    }

    /**
     * The address as somebody opens it themselves.
     */
    private function visit(string $path): TestResponse
    {
        $this->flushHeaders();

        return $this->get("/artifact-screens/{$path}", [
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Site' => 'none',
        ]);
    }

    /**
     * Every header of the second wall, word for word.
     */
    private function assertWalled(TestResponse $response): void
    {
        $response->assertHeader('Content-Security-Policy', self::POLICY);
        $response->assertHeader('Connection-Allowlist', '()');
        $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $response->assertHeader('Cache-Control', 'no-store, no-transform, private');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-DNS-Prefetch-Control', 'off');

        $response->assertHeader(
            'Permissions-Policy',
            'camera=(), microphone=(), clipboard-read=(), clipboard-write=(), fullscreen=()',
        );

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_a_frame_that_asks_for_the_drawing_gets_only_the_drawing(): void
    {
        [, , $screen] = $this->publishedScreen();

        $this->withHeaders(self::FRAMED)
            ->get(route('artifacts.screens.show', [
                $screen->id,
                'part' => 'drawing',
                'theme' => 'dark',
            ]))
            ->assertOk()
            ->assertSee('<html data-theme="dark">', false)
            ->assertSee('Orders');
    }
}
