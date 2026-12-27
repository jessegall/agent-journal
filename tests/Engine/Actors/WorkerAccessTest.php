<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\WorkerAccess;
use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkerAccess::class)]
final class WorkerAccessTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_is_open_to_its_user_the_agents_of_that_user_and_an_owner(): void
    {
        $workers = $this->app->make(WorkerAccess::class);
        $user = $this->actor();
        $agent = $this->agentActor();
        $colleague = $this->agentActor();

        $this->assertTrue($workers->isOpenTo($user, $agent->actorId()));
        $this->assertTrue($workers->isOpenTo($colleague, $agent->actorId()));
        $this->assertTrue($workers->isOpenTo($this->actingOwner(), $agent->actorId()));

        $stranger = $this->actor();

        $this->assertFalse($workers->isOpenTo($stranger, $agent->actorId()));
        $this->assertTrue($workers->isOpenTo($stranger, $user->actorId()));

        $this->assertThrows(fn () => $workers->assertOpenTo($stranger, $agent->actorId()), RecordMissing::class);
    }
}
