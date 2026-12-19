<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\Listeners\ObserveNativeSubagent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;

#[ListenerTest(ObserveNativeSubagent::class)]
final class ObserveNativeSubagentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_recorded_start_links_a_child_to_the_host_of_the_run(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude', None::create());

        $this->play($runId, 'claude', 'subagent start');

        $this->assertDatabaseHas('agents', [
            'parent_id' => $host->id,
            'subagent_type' => SubagentType::Native->value,
        ]);

        $this->assertDatabaseHas('native_occurrences', [
            'driver_run_id' => $runId,
            'host_actor_id' => $host->actorId,
        ]);
    }
}
