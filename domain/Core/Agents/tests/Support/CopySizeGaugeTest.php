<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Support\CopySizeGauge;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CopySizeGauge::class)]
final class CopySizeGaugeTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_it_adds_up_the_copies_and_names_the_largest_first(): void
    {
        $accountId = $this->codexAccount('Agents');

        foreach ([10, 25, 7, 1] as $gigabytes) {
            $this->dispatch(new RecordCopySizeCommand($this->agentOn($accountId)->id, new Some($gigabytes * 1024 ** 3)));
        }

        $this->agentOn($accountId);

        $reading = $this->app->make(CopySizeGauge::class)->read()->get();

        $this->assertSame(43.0 * 1024 ** 3, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['25 GB', '10 GB', '7 GB'], array_column($reading->causes, 'value'));
        $this->assertSame(route('agents.copies'), $reading->causes[0]->href->get());
    }
}
