<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\CommandBus;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest]
final class AgentCommandsWithoutChatTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_is_changed_by_who_it_works_for_and_by_nobody_else(): void
    {
        $owner = $this->actor();
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();

        Agent::query()->whereKey($agent->id)->update(['owner_actor_id' => $owner->actorId()]);

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ChatDomain::class]))]);

        $this->restartDomains();

        $this->app->forgetInstance(CommandBus::class);

        $change = ReaderActionAddress::of(UpdateAgentCommand::class, $agent->id, ['compactWindow' => 200_000]);

        $this->post($change)->assertRedirect();
        $this->withExceptionHandling()->actingAs($this->newActor())->post($change)->assertNotFound();
    }
}
