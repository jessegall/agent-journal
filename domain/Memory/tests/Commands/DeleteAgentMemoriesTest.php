<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\DeleteAgentMemories\DeleteAgentMemoriesCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Models\Memory;
use Domain\Memory\Resources\MemoryResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAgentMemoriesCommand::class)]
final class DeleteAgentMemoriesTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_memories_of_one_agent_go_and_those_of_another_stay(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $kept = $this->memoryOf($this->terminalAgent());

        $this->memoryOf($agent);

        $this->dispatch(new DeleteAgentMemoriesCommand($agent->actorId));

        $this->assertSame([$kept->id], Memory::query()->pluck('id')->all());
    }

    private function memoryOf(Actor $agent): MemoryResource
    {
        $create = new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9));

        return $this->asActor($agent, fn (): MemoryResource => $this->dispatch($create));
    }
}
