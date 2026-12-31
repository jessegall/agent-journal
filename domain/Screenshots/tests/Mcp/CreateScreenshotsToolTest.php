<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\ImageBuildLog;
use App\Engine\Utils\Contracts\SharedSignals;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Jobs\TakeScreenshots;
use Domain\Screenshots\Mcp\Tools\CreateScreenshotsTool;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Support\BrowserImage;
use Domain\Screenshots\Tests\Support\FakesBrowser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateScreenshotsTool::class)]
final class CreateScreenshotsToolTest extends EngineTestCase
{
    use FakesBrowser;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_call_that_names_no_page_is_refused_and_starts_nothing(): void
    {
        $this->fakeBrowser();

        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);

        $this->asActor($agent, static fn () => JournalServer::tool(CreateScreenshotsTool::class, []))
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.no_page')]);

        $this->assertSame([], $this->browserRuns);
    }

    public function test_a_page_written_in_the_call_is_pictured_in_every_width_and_kept_in_the_chat(): void
    {
        Storage::fake('uploads');
        $this->fakeBrowser();

        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);

        $call = ['html' => '<h1>Orders</h1>', 'widths' => ['wide', 'phone'], 'element' => 'h1'];

        $this->asActor($agent, static fn () => JournalServer::tool(CreateScreenshotsTool::class, $call))
            ->assertHasNoErrors()
            ->assertSee(['page-wide-light', 'page-phone-light', '"upload"']);

        $this->assertCount(1, $this->browserRuns);
        $this->assertSame(['h1', 'h1'], array_column($this->browserShots, 'element'));
        $this->assertSame(2, DB::table('uploads')->where('actor_id', $agent->actorId())->count());
    }

    public function test_a_page_that_is_too_large_is_refused(): void
    {
        $this->fakeBrowser();

        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);

        $large = ['html' => str_repeat('a', 1024 * 1024 + 1)];

        $this->asActor($agent, static fn () => JournalServer::tool(CreateScreenshotsTool::class, $large))
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.too_large', ['limit' => 1024])]);

        $this->assertSame([], $this->browserRuns);
    }

    public function test_a_run_that_is_not_over_is_given_by_the_same_call_and_no_other_starts(): void
    {
        Storage::fake('uploads');
        Queue::fake();
        $this->fakeBrowser();

        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);

        $call = ['html' => '<h1>Orders</h1>'];
        $signals = $this->createStub(SharedSignals::class);
        $this->app->instance(SharedSignals::class, $signals);

        $this->picture($agent, $call)->assertSee([__('screenshots.mcp.tools.create.still_running')]);
        $this->picture($agent, ['html' => '<h1>Other</h1>'])
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.busy')]);

        $job = Queue::pushed(TakeScreenshots::class)->sole();
        $this->app->call([$job, 'handle']);

        $this->picture($agent, $call)->assertSee(['page-wide-light', '"upload"']);

        $this->assertSame('checks', $job->connection);
        $this->assertCount(1, $this->browserRuns);
    }

    public function test_an_image_that_is_not_installed_runs_nothing(): void
    {
        $this->fakeBrowser(isInstalled: false);

        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);
        $call = ['html' => '<p>a</p>', 'widths' => ['wide', 'phone'], 'themes' => ['light', 'dark']];

        $this->picture($agent, $call)->assertHasErrors([__('screenshots.mcp.tools.create.refused.not_installed')]);

        $this->assertSame([], $this->browserRuns);
    }

    public function test_an_image_of_an_earlier_version_builds_nothing_and_asks_for_the_installation_again(): void
    {
        $this->fakeBrowser();

        $held = ImageInspection::from([
            'Id' => 'sha256:newer',
            'Os' => 'linux',
            'Architecture' => 'arm64',
            'Config' => [],
            'RootFS' => [],
        ]);
        $image = new DockerImage(BrowserImage::NAME, base_path(BrowserImage::DOCKERFILE));
        $this->app->make(ImageBuildLog::class)->note($image, $held);

        $agent = $this->agentActor();
        $this->workInRun($agent, $this->openInbox('Chat', $agent)->id);

        $this->picture($agent, ['html' => '<p>a</p>'])
            ->assertHasErrors([__('screenshots.mcp.tools.create.refused.not_installed')]);

        $this->assertSame([], $this->browserRuns);
        $this->assertSame(1, BrowserInstall::query()->count());
    }

    /**
     * @param  Actor  $agent
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function picture(Actor $agent, array $arguments): TestResponse
    {
        return $this->asActor($agent, static fn (): TestResponse => JournalServer::tool(
            CreateScreenshotsTool::class,
            $arguments,
        ));
    }
}
