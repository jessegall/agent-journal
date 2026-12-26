<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Options\None;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Listeners\ObserveNativeAgent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ObserveNativeAgent::class)]
final class ObserveNativeAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_recorded_start_links_a_child_to_the_host_of_the_run(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude', None::create());

        $this->play($runId, 'claude', 'subagent start');

        $this->assertDatabaseHas('agents', [
            'parent_id' => $host->id,
            'start_type' => AgentStartType::Native->value,
        ]);

        $this->assertDatabaseHas('native_occurrences', [
            'driver_run_id' => $runId,
            'host_actor_id' => $host->actorId,
        ]);
    }
}
