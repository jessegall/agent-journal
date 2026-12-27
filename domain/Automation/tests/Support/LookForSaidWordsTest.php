<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Support\LookForSaidWords;
use Domain\Automation\Support\SaidWordsCache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(LookForSaidWords::class)]
#[CoversClass(SaidWordsCache::class)]
#[TestSubject(LookForSaidWords::class)]
final class LookForSaidWordsTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_nothing_is_queued_while_no_automation_waits_for_words(): void
    {
        $this->actor();
        $this->automationAt('2027-02-01T10:30');

        $this->assertTrue($this->jobForCall()->isEmpty());
    }

    public function test_the_first_words_after_an_automation_waits_for_them_queue_the_search(): void
    {
        $this->actor();
        $this->assertTrue($this->jobForCall()->isEmpty());

        $automation = $this->automationOn(SaidTriggerData::word('blocked'));
        $job = $this->jobForCall()->get();
        $this->assertInstanceOf(StartSaidAutomations::class, $job);
        $this->assertSame('Blocked', $job->event->text);

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(false, 1)));
        $this->assertTrue($this->jobForCall()->isEmpty());

        $this->dispatch(new SwitchAutomationCommand($automation->id, SwitchAutomationData::new(true, 2)));
        $this->assertTrue($this->jobForCall()->isDefined());

        $this->dispatch(new DeleteAutomationCommand($automation->id));
        $this->assertTrue($this->jobForCall()->isEmpty());
    }

    public function test_an_automation_whose_failed_run_is_tried_again_waits_for_words_again(): void
    {
        $this->actor();
        $automation = $this->automationOn(SaidTriggerData::word('blocked'));

        $this->withoutDesks();
        $run = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $this->withDesks();

        $this->assertTrue($this->jobForCall()->isEmpty());

        $this->dispatch(new TryAutomationRunAgainCommand($automation->id, $run->id));
        $this->assertTrue($this->jobForCall()->isDefined());
    }

    public function test_the_words_after_the_first_read_no_records(): void
    {
        $this->actor();
        $this->automationOn(SaidTriggerData::word('blocked'));
        $this->jobForCall();

        $call = $this->blockedCall();
        $search = $this->app->make(LookForSaidWords::class);

        DB::enableQueryLog();

        $this->assertTrue($search->jobFor($call)->isDefined());
        $this->assertSame([], DB::getQueryLog());
    }

    /**
     * The job for a call of the acting user.
     *
     * @return Option<BusMessage>
     */
    private function jobForCall(): Option
    {
        return $this->app->make(LookForSaidWords::class)->jobFor($this->blockedCall());
    }

    /**
     * The acting user calls out that it is blocked.
     */
    private function blockedCall(): DeskCalled
    {
        return new DeskCalled('1', $this->current()->actor()->actorId(), 'Blocked');
    }
}
