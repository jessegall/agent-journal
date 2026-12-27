<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishAgentFilesAutomatically::class)]
final class PublishAgentFilesAutomaticallyTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_one_running_agent_among_nine_stopped_ones_gives_one_delivery(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $this->dispatch(new UpdateSettingCommand(AutomaticPublishing::SETTING, true));

        $running = $this->agentActor();
        $agents = [$running];

        for ($stopped = 1; $stopped <= 9; $stopped++) {
            $agents[] = $this->agentActor();
        }

        foreach ($agents as $agent) {
            $version = CreatePublicationVersionData::new([]);

            $this->dispatch(new CreatePublicationVersionCommand($agent->actorId(), 0, $version));
        }

        $this->workInRun($running, 'inbox:chat');

        $this->app->call([new PublishAgentFilesAutomatically(), 'handle']);

        Bus::assertDispatchedTimes(InstallAgentPublication::class, 1);

        Bus::assertDispatched(
            InstallAgentPublication::class,
            static fn (InstallAgentPublication $job): bool => $job->actorId === $running->actorId(),
        );
    }
}
