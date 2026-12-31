<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\AddAgentProgram\AddAgentProgramCommand;
use Domain\Toolkits\Commands\AnswerAgentProgram\AnswerAgentProgramCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Events\AgentProgramAnswered;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsAgentPrograms;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerAgentProgramCommand::class)]
final class AnswerAgentProgramTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsAccounts;
    use SeedsAgentPrograms;
    use UsesTestCatalogues;

    public function test_a_ready_build_puts_the_agent_on_its_image_and_says_so_once(): void
    {
        [$agent, $image] = $this->askedImage();

        $this->recordEvents();

        $this->dispatch(new AnswerAgentProgramCommand($image->id));
        $this->assertRaisedTimes(AgentProgramAnswered::class, 0);

        $this->endProgramBuild($image);
        $this->dispatch(new AnswerAgentProgramCommand($image->id));
        $this->dispatch(new AnswerAgentProgramCommand($image->id));

        $this->assertRaisedTimes(AgentProgramAnswered::class, 1);
        $this->assertDatabaseHas('toolkit_image_choices', ['toolkit_image_id' => $image->id, 'actor_id' => $agent]);
    }

    public function test_a_failed_build_leaves_the_agent_as_it_was_and_says_why(): void
    {
        [, $image] = $this->askedImage();

        $this->recordEvents();
        $this->endProgramBuild($image, ImageStatus::Failed);
        $this->dispatch(new AnswerAgentProgramCommand($image->id));

        $this->assertRaisedTimes(AgentProgramAnswered::class, 1);
        $this->assertDatabaseCount('toolkit_image_choices', 0);
    }

    public function test_a_user_who_may_no_longer_change_the_agent_when_it_is_built_leaves_it_as_it_was(): void
    {
        [, $image] = $this->askedImage();

        $this->endProgramBuild($image);
        $this->allowProgramBy($image, $this->newActor()->actorId());
        $this->recordEvents();
        $this->dispatch(new AnswerAgentProgramCommand($image->id));

        $this->assertRaisedTimes(AgentProgramAnswered::class, 1);
        $this->assertDatabaseCount('toolkit_image_choices', 0);
    }

    /**
     * An agent that asked for the program, with the image that builds for it.
     *
     * @return array{string, ToolkitImage}
     */
    private function askedImage(): array
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('codex');
        $this->observeTarget('claude');

        $user = $this->actor()->actorId();
        $agent = $this->agentActor()->actorId();
        $this->importCatalogue('first');

        $this->dispatch(new AddAgentProgramCommand($agent, 'demo', $user));

        return [$agent, $this->programImage($agent, 'demo')];
    }
}
