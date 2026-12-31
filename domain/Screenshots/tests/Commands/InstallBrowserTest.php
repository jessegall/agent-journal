<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Screenshots\Commands\InstallBrowser\InstallBrowserCommand;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Enums\BrowserState;
use Domain\Screenshots\Jobs\InstallBrowserImage;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\Policies\BrowserInstallPolicy;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallBrowserCommand::class)]
final class InstallBrowserTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_first_press_starts_one_installation_on_the_worker_for_long_jobs(): void
    {
        [, , $install] = $this->asked();

        Queue::fake();

        $this->dispatch(new InstallBrowserCommand($install->id));
        $this->dispatch(new InstallBrowserCommand($install->id));

        Queue::assertPushed(InstallBrowserImage::class, static fn (InstallBrowserImage $job): bool => $job->connection === 'long');
        Queue::assertPushedTimes(InstallBrowserImage::class, 1);

        $this->assertSame(BrowserState::Installing, BrowserInstall::query()->firstOrFail()->state);
    }

    public function test_a_user_of_the_chat_installs_it_and_no_agent_does(): void
    {
        [$user, $agent, $install] = $this->asked();
        $policy = $this->app->make(BrowserInstallPolicy::class);

        $this->assertTrue($policy->update($user, $install));
        $this->assertFalse($policy->update($agent, $install));
        $this->assertFalse($policy->update($this->newActor(), $install));
    }

    /**
     * The user, the agent and what the agent asked for in their chat.
     *
     * @return array{Actor, Actor, BrowserInstall}
     */
    private function asked(): array
    {
        $agent = $this->agentActor();
        $user = $this->actor();
        $inboxId = $this->openInbox('Chat', $user, $agent)->id;

        $this->asActor($agent, fn () => $this->dispatch(new RequestBrowserCommand($inboxId)));

        return [$user, $agent, BrowserInstall::query()->firstOrFail()];
    }
}
