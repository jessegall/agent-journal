<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Jobs\PublishAgentFilesAutomatically;
use App\Engine\Publishing\Listeners\PublishChange;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Illuminate\Support\Facades\Bus;

#[ListenerTest(PublishChange::class)]
final class PublishChangeTest extends EngineTestCase
{
    public function test_a_changed_skill_is_published_to_the_agents_only_while_the_switch_is_on(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actorId = $this->actor()->actorId();

        $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 0, CreatePublicationVersionData::new([])),
        );

        $this->skill('Deploy');

        $deliveriesWhileOff = count(Bus::dispatched(InstallAgentPublication::class));

        $this->dispatch(new UpdateSettingCommand(PublishAgentFilesAutomatically::AUTOMATIC, true));
        $this->skill('Review');

        $this->assertSame(0, $deliveriesWhileOff);

        Bus::assertDispatched(
            InstallAgentPublication::class,
            static fn (InstallAgentPublication $job): bool => $job->actorId === $actorId,
        );
    }

    /**
     * A new skill of that name.
     */
    private function skill(string $name): void
    {
        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: $name, description: 'Read before working.', body: '# Work'),
            ),
        );
    }
}
