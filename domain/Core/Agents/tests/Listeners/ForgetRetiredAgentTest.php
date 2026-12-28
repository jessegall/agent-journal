<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Events\ActorRetired;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Listeners\ForgetRetiredAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetRetiredAgent::class)]
final class ForgetRetiredAgentTest extends EngineTestCase
{
    use SeedsAccounts;

    #[WritesRecords('an agent whose row is gone, without the events of its deletion')]
    public function test_an_agent_is_looked_for_once_until_it_is_gone(): void
    {
        $this->actor();

        $agentId = $this->agentActor()->actorId();
        $agents = $this->app->make(AgentActorType::class);

        $agents->includesId($agentId);

        DB::enableQueryLog();

        $this->assertTrue($agents->includesId($agentId));
        $this->assertSame([], DB::getQueryLog());

        Agent::query()->forActorIds([$agentId])->toBase()->delete();

        event(new ActorRetired($agentId));

        $this->assertFalse($agents->includesId($agentId));
    }

    public function test_an_actor_that_is_no_agent_yet_is_looked_for_each_time(): void
    {
        $agents = $this->app->make(AgentActorType::class);

        $this->assertFalse($agents->includesId($this->actor()->actorId()));
        $this->assertFalse($agents->includesId($this->actor()->actorId()));
    }
}
