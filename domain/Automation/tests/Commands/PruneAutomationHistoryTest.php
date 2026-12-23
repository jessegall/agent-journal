<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Automation\Commands\PruneAutomationHistory\PruneAutomationHistoryCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PruneAutomationHistoryCommand::class)]
final class PruneAutomationHistoryTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_a_lowered_count_takes_the_oldest_runs_away_and_one_always_stays(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-02-01T10:30');

        foreach (['1', '2', '3'] as $key) {
            $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new($key)));
        }

        $this->dispatch(new UpdateSettingCommand(HistoryPruner::KEPT, 1));
        $this->dispatch(new PruneAutomationHistoryCommand($automation->id));
        $this->dispatch(new PruneAutomationHistoryCommand($automation->id));

        $this->assertSame(['now:3'], $this->stored($automation->id)->runs()->pluck('occurrence')->all());
    }
}
