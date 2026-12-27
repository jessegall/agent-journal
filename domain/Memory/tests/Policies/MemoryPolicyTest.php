<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Models\Memory;
use Domain\Memory\Policies\MemoryPolicy;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MemoryPolicy::class)]
final class MemoryPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;

    public function test_an_agent_changes_its_own_memories_and_those_of_its_children_alone(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $changes = ['memory' => $this->newMemoryId($child), 'text' => 'The port is 8081.'];
        $removal = ['memory' => $changes['memory']];
        $unavailable = [__('core.policy.unavailable')];
        $stranger = $this->agentActor();

        $this->useToolOf(UpdateMemoryTool::class, $stranger, $changes)->assertHasErrors($unavailable);
        $this->useToolOf(DeleteMemoryTool::class, $stranger, $removal)->assertHasErrors($unavailable);

        $this->useToolOf(UpdateMemoryTool::class, $child, $changes)->assertHasNoErrors();
        $this->useToolOf(DeleteMemoryTool::class, $parent, $removal)->assertHasNoErrors();

        $this->assertSame(0, Memory::query()->count());
    }

    /**
     * The id of a new memory of the agent.
     */
    private function newMemoryId(Actor $agent): string
    {
        $command = new CreateMemoryCommand(CreateMemoryData::new(text: 'The port is 8080.', weight: 5));

        return $this->asActor($agent, fn (): string => $this->dispatch($command)->id);
    }
}
