<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\CopyRoomGauge;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CopyRoomGauge::class)]
final class CopyRoomGaugeTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_it_adds_up_the_copies_and_names_the_largest_first(): void
    {
        $accountId = $this->codexAccount('Agents');

        foreach ([10, 25, 7, 1] as $gigabytes) {
            Agent::query()
                ->whereKey($this->agentOn($accountId)->id)
                ->update(['copy_bytes' => $gigabytes * 1024 ** 3]);
        }

        $this->agentOn($accountId);

        $reading = $this->app->make(CopyRoomGauge::class)->read()->get();

        $this->assertSame(43.0 * 1024 ** 3, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['25 GB', '10 GB', '7 GB'], array_column($reading->causes, 'value'));
        $this->assertSame(route('agents.copies'), $reading->causes[0]->href->get());
    }
}
