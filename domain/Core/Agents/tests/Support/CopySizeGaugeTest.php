<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\CopySizeGauge;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CopySizeGauge::class)]
final class CopySizeGaugeTest extends EngineTestCase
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

        $reading = $this->app->make(CopySizeGauge::class)->read()->get();

        $this->assertSame(43.0 * 1024 ** 3, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['25 GB', '10 GB', '7 GB'], array_column($reading->causes, 'value'));
        $this->assertSame(route('agents.copies'), $reading->causes[0]->href->get());
    }
}
