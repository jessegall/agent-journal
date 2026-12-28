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
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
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

    public function test_other_changes_wait_until_somebody_stops_writing_a_text(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $this->dispatch(new UpdateSettingCommand(AutomaticPublishing::SETTING, true));

        $running = $this->agentActor();
        $actorId = $running->actorId();
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, CreatePublicationVersionData::new([])));
        $this->workInRun($running, 'inbox:chat');

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Deploy', description: 'Read before working.', body: '# Deploy'),
            ),
        );

        $published = Bus::dispatched(InstallAgentPublication::class)->count();

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: 'Tag', textVersion: 1)));
        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Review', description: 'Read before working.', body: '# Review'),
            ),
        );

        $this->app->call([new PublishAgentFilesAutomatically(), 'handle']);

        Bus::assertDispatchedTimes(InstallAgentPublication::class, $published);

        $this->travel(AutomaticPublishing::WRITING_SECONDS + 1)->seconds();
        $this->app->call([new PublishAgentFilesAutomatically(), 'handle']);

        Bus::assertDispatchedTimes(InstallAgentPublication::class, $published + 1);
    }
}
