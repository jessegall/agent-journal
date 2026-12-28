<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\StartSession;
use Illuminate\Cache\Events\RetrievingKey;
use Illuminate\Session\CacheBasedSessionHandler;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(StartSession::class)]
final class StartSessionTest extends EngineTestCase
{
    use SwitchesPages;

    private const string PAGE = '/settings/resources';

    private const string ID = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    /**
     * @var array<string, mixed>
     */
    private array $shown;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();
        $this->actingOwner();
        $this->withCookie(config('session.cookie'), self::ID);

        $this->shown = $this->openWhole(self::PAGE);
    }

    public function test_a_save_refused_while_the_page_reloads_a_value_still_shows_why(): void
    {
        $opened = $this->stored();
        $refused = $this->refuseSave();

        $this->store($opened);
        $this->readWhile(fn () => $this->store($refused));

        $this->readErrors()->assertJsonStructure(['props' => ['errors' => ['agents']]]);
    }

    public function test_a_second_refusal_stays_while_the_first_is_still_being_read(): void
    {
        $refused = $this->refuseSave();

        $this->readWhile(fn () => $this->store($refused));

        $this->readErrors()->assertJsonStructure(['props' => ['errors' => ['agents']]]);
    }

    public function test_the_user_is_shown_a_refusal_once(): void
    {
        $this->refuseSave();

        $this->readErrors()->assertJsonStructure(['props' => ['errors' => ['agents']]]);
        $this->readErrors()->assertJsonPath('props.errors', []);
    }

    public function test_a_read_no_user_made_uses_up_no_refusal(): void
    {
        $refused = $this->refuseSave();

        $this->readErrors(['Journal-Request-Cause' => 'automatic'])->assertOk();
        $this->assertSame($refused, $this->stored());

        $this->readErrors(['Purpose' => 'prefetch'])->assertOk();
        $this->assertSame($refused, $this->stored());
    }

    public function test_the_token_and_the_address_to_go_back_to_stay_after_a_read(): void
    {
        $opened = $this->stored();

        $this->readErrors()->assertOk();

        $this->assertSame($opened, $this->stored());
        $this->assertStringContainsString('_token', $opened);
        $this->assertSame(url(self::PAGE), data_get(json_decode($opened, true), '_previous.url'));
    }

    public function test_what_a_read_puts_in_the_session_itself_is_saved(): void
    {
        $this->readWhile(static fn () => session()->put('draft', 'Garden'));

        $this->assertSame('Garden', data_get(json_decode($this->stored(), true), 'draft'));
    }

    public function test_a_token_and_an_address_to_go_back_to_that_a_read_changes_are_saved(): void
    {
        $opened = json_decode($this->stored(), true);

        $this->readWhile(static function (): void {
            session()->regenerateToken();
            session()->setPreviousUrl('https://journal.test/tasks');
        });

        $stored = json_decode($this->stored(), true);

        $this->assertSame(session()->token(), $stored['_token']);
        $this->assertNotSame($opened['_token'], $stored['_token']);
        $this->assertSame('https://journal.test/tasks', data_get($stored, '_previous.url'));
    }

    public function test_a_read_that_ends_after_the_user_signed_out_elsewhere_does_not_sign_them_in_again(): void
    {
        $opened = $this->stored();

        session()->flush();
        $this->post(route('logout'))->assertRedirect();
        $this->assertSame('', $this->stored());

        $this->actingOwner();
        $this->store($opened);
        $this->readWhile(static fn () => session()->getHandler()->destroy(self::ID));

        $this->assertSame('', $this->stored());
    }

    public function test_a_read_after_the_session_ended_keeps_the_token_of_the_new_one(): void
    {
        session()->getHandler()->destroy(self::ID);

        $this->readErrors()->assertOk();

        $this->assertStringContainsString(session()->token(), $this->stored());
    }

    public function test_a_read_keeps_the_session_as_long_as_any_other_request(): void
    {
        $minutes = config('session.lifetime') - 1;

        $this->travel($minutes)->minutes();
        $this->readErrors()->assertOk();
        $this->travel($minutes)->minutes();

        $this->assertNotSame('', $this->stored());
    }

    public function test_a_read_gets_a_session_that_stands_in_a_cache_once(): void
    {
        $opened = $this->stored();

        session()->setHandler(new CacheBasedSessionHandler(Cache::store('array'), config('session.lifetime')));
        $this->store($opened);

        $reads = 0;
        Event::listen(static function (RetrievingKey $event) use (&$reads): void {
            $reads += (int) ($event->key === self::ID);
        });

        $this->readErrors()->assertOk();

        $this->assertSame(1, $reads);
    }

    /**
     * The session as it is stored after the server refused a save of the page.
     */
    private function refuseSave(): string
    {
        session()->flush();

        $this->from(self::PAGE)
            ->post(route('settings.resources.apply'), ['agents' => -1])
            ->assertRedirect(self::PAGE);

        return $this->stored();
    }

    /**
     * Reads one value of the page, and does the work before the answer is there.
     *
     * @param  callable(): mixed  $work
     */
    private function readWhile(callable $work): void
    {
        Inertia::share('slow', static function () use ($work): string {
            $work();

            return 'read';
        });

        $this->readFromPage('slow')->assertJsonPath('props.slow', 'read');
    }

    /**
     * Reads why the last save was refused, as the page does after it.
     *
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function readErrors(array $headers = []): TestResponse
    {
        return $this->readFromPage('errors', $headers);
    }

    /**
     * Reads the named value of the page as its browser does, in a process that knows only the stored session.
     *
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function readFromPage(string $name, array $headers = []): TestResponse
    {
        session()->flush();

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', ...$headers]);

        return $this->reload($this->shown, $name, self::PAGE);
    }

    /**
     * What the session holds in its store, empty when it ended.
     */
    private function stored(): string
    {
        return session()->getHandler()->read(self::ID);
    }

    /**
     * Puts the session in its store, as another request does.
     */
    private function store(string $session): void
    {
        session()->getHandler()->write(self::ID, $session);
    }
}
