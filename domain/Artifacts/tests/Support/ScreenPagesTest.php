<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Support\ScreenPages;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Mcp\Tools\CreateScreenshotsTool;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\ScreenshotsDomain;
use Domain\Screenshots\Tests\Support\FakesBrowser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenPages::class)]
#[RequiresOptionalDomain(ScreenshotsDomain::class)]
final class ScreenPagesTest extends EngineTestCase
{
    use FakesBrowser;
    use FakesStillContainer;
    use SeedsAccounts;
    use SeedsInbox;
    use ShowsScreens;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('uploads');
    }

    public function test_one_run_gives_every_width_and_theme_of_a_screen_and_keeps_each_picture(): void
    {
        [$maker, $id] = $this->made();
        $this->workInRun($maker, $this->openInbox('Chat', $maker)->id);
        $this->fakeBrowser();

        $this->picture($maker, ['artifact' => $id, 'widths' => ['wide', 'phone'], 'themes' => ['light', 'dark']])
            ->assertHasNoErrors()
            ->assertSee(['home-wide-light', 'home-phone-dark', '"upload"']);

        $this->assertCount(1, $this->browserRuns);
        $this->assertSame([1280, 1280, 390, 390], array_column($this->browserShots, 'width'));
        $this->assertSame(4, DB::table('uploads')->where('actor_id', $maker->actorId())->count());
    }

    public function test_an_artifact_the_agent_may_not_read_is_not_pictured(): void
    {
        [, $id] = $this->made();
        $other = $this->agentActor();
        $this->workInRun($other, $this->openInbox('Chat', $other)->id);
        $this->fakeBrowser();

        $this->picture($other, ['artifact' => $id])->assertHasErrors([__('core.policy.unavailable')]);

        $this->assertSame([], $this->browserRuns);
    }

    public function test_screens_that_are_still_being_made_are_said_to_be(): void
    {
        Queue::fake();

        [$maker, $id] = $this->publishedScreen();
        $this->workInRun($maker, $this->openInbox('Chat', $maker)->id);
        $this->fakeBrowser();

        $this->picture($maker, ['artifact' => $id])->assertHasErrors([__('artifacts.refused.still_being_made')]);
    }

    public function test_without_the_browser_nothing_runs_and_the_chat_is_asked_for_it(): void
    {
        [$maker, $id] = $this->made();
        $this->workInRun($maker, $this->openInbox('Chat', $maker)->id);
        $this->fakeBrowser(isInstalled: false);

        $this->picture($maker, ['artifact' => $id])
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.not_installed')]);

        $this->assertSame([], $this->browserRuns);
        $this->assertSame(1, BrowserInstall::query()->count());
    }

    /**
     * The maker and the id of a design whose screen is made.
     *
     * @return array{Actor, string}
     */
    private function made(): array
    {
        $this->fakeStillContainer();

        Queue::fake([MakeStillScreens::class]);

        [$maker, $id] = $this->publishedScreen();

        $this->app->call([new MakeStillScreens($maker->actorId()), 'handle']);

        return [$maker, $id];
    }

    /**
     * @param  Actor  $actor
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function picture(Actor $actor, array $arguments): TestResponse
    {
        return $this->asActor($actor, static fn (): TestResponse => JournalServer::tool(
            CreateScreenshotsTool::class,
            $arguments,
        ));
    }
}
