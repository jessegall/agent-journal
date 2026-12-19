<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Validation\ValidationException;

#[CommandTest(UpdateAgentCommand::class)]
final class UpdateAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_only_the_name_changes(): void
    {
        $agent = $this->agent();

        $this->recordEvents();

        $updated = $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new('Grace')));

        $this->assertSame([$agent->number, $agent->actorId, 'Grace'], [
            $updated->number,
            $updated->actorId,
            $updated->name,
        ]);

        $this->assertRaised(AgentUpdated::class);
    }

    public function test_a_native_child_keeps_its_name(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new('Grace'))),
            AgentRefused::class,
        );
    }

    public function test_the_agents_actor_goes_by_the_new_name(): void
    {
        $agent = $this->agent();

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new('Grace')));

        $actor = Actor::query()->findOrFail($agent->actorId);

        $this->assertSame('Grace', $actor->name());
    }

    public function test_the_model_and_effort_change_for_the_next_run(): void
    {
        $agent = $this->agent();

        $data = UpdateAgentData::new(model: 'opus', effort: 'high');

        $this->dispatch(new UpdateAgentCommand($agent->id, $data));

        $stored = $this->domain(AgentsApi::class)->findOrFail($agent->id);

        $this->assertSame([Model::Opus, Effort::High], [$stored->model, $stored->effort]);
    }

    public function test_the_same_name_changes_nothing(): void
    {
        $agent = $this->agent();

        $this->recordEvents();

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new('Ada')));

        $this->assertNotRaised(AgentUpdated::class);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $agent = $this->agent();

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(''))),
            ValidationException::class,
        );

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'name' => 'Ada',
        ]);
    }

    private function agent(): AgentResource
    {
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        return $this->dispatch(
            new CreateAgentCommand(
                $participant->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
    }
}
