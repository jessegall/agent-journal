<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\States\ToolkitsRootState;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitsRootState::class)]
final class ToolkitsRootStateTest extends EngineTestCase
{
    use ProposesImageTools;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_agent_that_proposed_hears_the_answer(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();
        $proposal = $this->propose($agent, $image);

        $this->dispatch(new ApproveImageProposalCommand($proposal->id));

        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));
        $listen = new ListenHookCommand($agent->actorId(), $call);
        $answer = $this->asActor($agent, fn () => $this->dispatch($listen));

        $this->assertStringContainsString('rsync', $answer->context->getOrElse(''));
    }
}
