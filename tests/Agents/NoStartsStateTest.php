<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\NoStartsState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoStartsState::class)]
final class NoStartsStateTest extends EngineTestCase
{
    use SeedsAccounts;

    #[TestWith(['claude', 'Agent'])]
    #[TestWith(['claude', 'Workflow'])]
    #[TestWith(['codex', 'spawn_agent'])]
    public function test_no_agent_starts_while_switched_off_and_again_once_on(string $driver, string $tool): void
    {
        $this->actor();

        $agent = $this->newAgentOn($driver);

        $this->switchStarts($agent, false);

        $native = $this->request($agent, $tool, ToolType::Agent);
        $dispatch = $this->request($agent, 'mcp__journal__agents_dispatch', ToolType::Journal);
        $many = $this->request($agent, 'mcp__journal__agents_dispatch_many', ToolType::Journal);

        foreach ([$native, $dispatch, $many] as $response) {
            $this->assertSame(HookDecision::Deny, $response->decision);
            $this->assertSame(__('agents.prompts.starts_off'), $response->reason->get());
        }

        $this->switchStarts($agent, true);

        $this->assertNotSame(HookDecision::Deny, $this->request($agent, $tool, ToolType::Agent)->decision);
    }

    private function newAgentOn(string $driver): AgentResource
    {
        if ($driver === 'claude') {
            return $this->terminalAgent();
        }

        return $this->agentOn($this->codexAccount('Codex'));
    }

    private function switchStarts(AgentResource $agent, bool $isAllowed): void
    {
        $data = SwitchAgentAbilitiesData::new(startsAgents: $isAllowed);

        $this->dispatch(new SwitchAgentAbilitiesCommand($agent->id, $data));
    }

    private function request(AgentResource $agent, string $tool, ToolType $type): HookResponse
    {
        $call = new HookCall('PreToolUse', [], $type, toolName: new Some($tool));

        return $this->asActor(
            $agent,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($agent->actorId, $call)),
        );
    }
}
