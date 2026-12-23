<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Jobs\PublishAfterWriting;
use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Publishing\Listeners\PublishChange;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(PublishChange::class)]
final class PublishChangeTest extends EngineTestCase
{
    public function test_a_changed_skill_is_published_to_the_agents_only_while_the_switch_is_on(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actor = $this->actor();
        $actorId = $actor->actorId();

        $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 0, CreatePublicationVersionData::new([])),
        );

        $this->workInRun($actor, 'inbox:chat');

        $this->skill('Deploy');

        $deliveriesWhileOff = count(Bus::dispatched(InstallAgentPublication::class));

        $this->dispatch(new UpdateSettingCommand(AutomaticPublishing::SETTING, true));
        $this->skill('Review');

        $this->assertSame(0, $deliveriesWhileOff);

        Bus::assertDispatched(
            InstallAgentPublication::class,
            static fn (InstallAgentPublication $job): bool => $job->actorId === $actorId,
        );
    }

    public function test_a_text_somebody_writes_in_is_published_once_the_writing_stops(): void
    {
        $this->actor();

        $skill = $this->skill('Deploy');

        Queue::fake();

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: 'Tag', textVersion: 1)));
        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: 'Tag it.', textVersion: 2)));

        Queue::assertNotPushed(PublishAgentFilesAutomatically::class);

        Queue::assertPushed(
            PublishAfterWriting::class,
            static fn (PublishAfterWriting $job): bool => $job->delay === 300,
        );
    }

    /**
     * A new skill of that name.
     */
    private function skill(string $name): SkillResource
    {
        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: $name, description: 'Read before working.', body: '# Work'),
            ),
        );
    }
}
