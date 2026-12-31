<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Enums\BrowserState;
use Domain\Screenshots\Jobs\InstallBrowserImage;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Support\BrowserImage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallBrowserImage::class)]
final class InstallBrowserImageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_once_built_every_chat_that_asked_has_the_browser(): void
    {
        $built = [];
        $docker = $this->createStub(DockerService::class);

        $docker->method('buildImage')->willReturnCallback(static function (DockerImage $image) use (&$built): void {
            $built[] = $image->name();
        });

        $this->app->instance(DockerService::class, $docker);

        $first = $this->askedInChat();
        $this->askedInChat();

        $this->app->call([new InstallBrowserImage($first), 'handle']);

        $this->assertSame([BrowserImage::NAME], $built);
        $this->assertSame(
            [BrowserState::Installed, BrowserState::Installed],
            BrowserInstall::query()->get()->pluck('state')->all(),
        );
    }

    public function test_a_build_that_fails_can_be_tried_again(): void
    {
        $docker = $this->createStub(DockerService::class);
        $docker->method('buildImage')->willThrowException(new ImageBuildFailed('No network.'));

        $this->app->instance(DockerService::class, $docker);

        $this->app->call([new InstallBrowserImage($this->askedInChat()), 'handle']);

        $install = BrowserInstall::query()->firstOrFail();

        $this->assertSame(BrowserState::Failed, $install->state);
        $this->assertTrue($install->isInstallable());
    }

    private function askedInChat(): string
    {
        Queue::fake();

        $inboxId = $this->openInbox('Chat', $this->agentActor())->id;

        return $this->dispatch(new RequestBrowserCommand($inboxId))->id;
    }
}
