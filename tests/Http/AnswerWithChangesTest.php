<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\MessagesSent;
use App\Http\Live\RecordsChanged;
use App\Http\Middleware\AnswerWithChanges;
use Domain\Core\Inboxes\Events\InboxUnarchived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Support\Header;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RoutesChildPages;
use Tests\Support\SwitchesPages;

/**
 * An action of a page is answered with what it changed.
 */
#[EngineTest(AnswerWithChanges::class)]
final class AnswerWithChangesTest extends EngineTestCase
{
    use RoutesChildPages;
    use SwitchesPages;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->routeChildPages();
        $this->routeActions();
        $this->freezeSecond();
        $this->actor();
    }

    public function test_the_page_sends_the_live_props_that_follow_what_the_action_raised(): void
    {
        $sent = $this->pressed('/test-actions/open')->json();

        $this->assertSame('/test-shelves/1', $sent['url']);
        $this->assertSame('live of 1', $sent['props']['live']);
        $this->assertSame('books of 1', $sent['props']['books']);
        $this->assertArrayHasKey('live', $sent['liveProps']);
    }

    public function test_an_action_that_raises_nothing_brings_no_live_prop(): void
    {
        $sent = $this->pressed('/test-actions/nothing')->json();

        $this->assertArrayNotHasKey('live', $sent['props']);
        $this->assertArrayNotHasKey('books', $sent['props']);
        $this->assertArrayNotHasKey('system', $sent['props']);
    }

    public function test_what_says_nothing_of_its_changes_always_comes(): void
    {
        $props = $this->pressed('/test-actions/nothing')->json('props');

        $this->assertSame('lazy of 1', $props['lazy']);
        $this->assertSame('always of 1', $props['always']);
        $this->assertArrayHasKey('plain', $props);
    }

    public function test_what_the_browser_reads_by_itself_stays_as_it_is(): void
    {
        $sent = $this->pressed('/test-actions/open')->json();

        $this->assertArrayNotHasKey('list', $sent['props']);
        $this->assertArrayNotHasKey('once', $sent['props']);
        $this->assertArrayNotHasKey('optional', $sent['props']);
        $this->assertArrayNotHasKey('navigation', $sent['props']);
        $this->assertArrayNotHasKey('deferredProps', $sent);
    }

    public function test_a_refused_action_brings_its_errors_and_no_live_prop(): void
    {
        $props = $this->withExceptionHandling()->pressed('/test-actions/refuse')->json('props');

        $this->assertSame(['name' => 'Too long.'], $props['errors']);
        $this->assertArrayNotHasKey('live', $props);
    }

    public function test_an_action_that_goes_to_another_page_brings_it_whole_and_says_what_goes(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $whole = $this->openWhole('/test-shelves/2/notes');

        $sent = $this->press($shown, 'post', '/test-actions/leave')->json();

        $this->assertSame([], $sent['props']['childPage']['kept']);
        $this->assertEqualsCanonicalizing(
            ['books', 'covers', 'optional', 'dialog'],
            $sent['props']['childPage']['dropped'],
        );
        $this->assertEquals($whole['props'], self::shownAfter($shown, $sent)['props']);
    }

    public function test_an_action_that_goes_to_another_page_leaves_out_what_it_did_not_change(): void
    {
        $shown = $this->openWhole('/test-shelves/1/notes');
        $whole = $this->openWhole('/test-shelves/1');

        $unchanged = $this->press($shown, 'post', '/test-actions/close')->json();
        $changed = $this->press($shown, 'post', '/test-actions/remove')->json();

        $this->assertContains('live', $unchanged['props']['childPage']['kept']);
        $this->assertNotContains('live', $changed['props']['childPage']['kept']);
        $this->assertSame('live of 1', $changed['props']['live']);
        $this->assertEquals($whole['props'], self::shownAfter($shown, $unchanged)['props']);
        $this->assertEquals($whole['props'], self::shownAfter($shown, $changed)['props']);
    }

    public function test_the_changes_of_an_action_are_given_once(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        $this->press($shown, 'post', '/test-actions/open');

        $asked = [AnswerWithChanges::ACTION_HEADER => 'pressed-action'];

        $again = $this->withHeaders($asked)->reload($shown, AnswerWithChanges::CHANGES, $shown['url'])->json('props');

        $this->assertArrayHasKey('live', $again);
        $this->assertArrayHasKey('list', $again);
    }

    public function test_the_live_update_names_the_action_that_caused_it(): void
    {
        Event::fake([RecordsChanged::class]);

        $this->pressed('/test-actions/open');

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->broadcastWith() === ['cause' => 'pressed-action'],
        );
    }

    public function test_an_action_that_names_its_own_props_gets_those_and_is_named_by_its_live_update(): void
    {
        $shown = $this->openWhole('/test-shelves/1');

        Event::fake([RecordsChanged::class]);

        $props = $this->follow($shown, 'post', '/test-actions/open', [], [
            Header::PARTIAL_COMPONENT => $shown['component'],
            Header::PARTIAL_ONLY => 'books',
            AnswerWithChanges::ACTION_HEADER => 'pressed-action',
        ])->json('props');

        $this->assertSame('books of 1', $props['books']);
        $this->assertArrayNotHasKey('live', $props);

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->broadcastWith() === ['cause' => 'pressed-action'],
        );
    }

    public function test_an_id_that_is_none_is_refused(): void
    {
        $shown = $this->openWhole('/test-shelves/1');
        $asked = [AnswerWithChanges::ACTION_HEADER => '<b>'];

        $this->withExceptionHandling()->withHeaders($asked)
            ->reload($shown, AnswerWithChanges::CHANGES, $shown['url'])
            ->assertBadRequest();
    }

    /**
     * The answer to the action, pressed on the page of the first shelf.
     *
     * @param  string  $address
     * @return TestResponse<Response>
     */
    private function pressed(string $address): TestResponse
    {
        $shown = $this->openWhole('/test-shelves/1');

        // The action is a request of its own, which knows nothing of what was raised before it.
        $this->app->forgetScopedInstances();

        return $this->press($shown, 'post', $address)->assertOk();
    }

    /**
     * Adds an address for each thing an action can do.
     */
    private function routeActions(): void
    {
        Route::middleware('web')->group(static function (): void {
            Route::post('/test-actions/open', static function (): RedirectResponse {
                event(new InboxUnarchived('inbox-1'));
                event(new MessagesSent());

                return back();
            });
            Route::post('/test-actions/nothing', static fn (): RedirectResponse => back());
            Route::post('/test-actions/close', static fn (): RedirectResponse => redirect('/test-shelves/1'));
            Route::post('/test-actions/remove', static function (): RedirectResponse {
                event(new InboxUnarchived('inbox-1'));

                return redirect('/test-shelves/1');
            });
            Route::post('/test-actions/leave', static fn (): RedirectResponse => redirect('/test-shelves/2/notes'));
            Route::post(
                '/test-actions/refuse',
                static fn () => throw ValidationException::withMessages(['name' => 'Too long.']),
            );
        });
    }
}
