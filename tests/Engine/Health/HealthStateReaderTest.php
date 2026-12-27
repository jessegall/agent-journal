<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\HealthStateReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[TestSubject(HealthStateReader::class)]
final class HealthStateReaderTest extends EngineTestCase
{
    use RecordsHealth;

    public function test_a_measure_is_fine_near_its_limit_or_over_it(): void
    {
        $this->showAlert(HealthMeasure::Queue);

        $this->measure(HealthMeasure::Processor, 80);
        $this->measure(HealthMeasure::FailedJobs, 10);

        $states = $this->states();

        $this->assertSame(HealthStatus::Over, $states['queue']->state);
        $this->assertSame(HealthStatus::Near, $states['processor']->state);
        $this->assertTrue($states['processor']->since()->isDefined());
        $this->assertSame(HealthStatus::Fine, $states['failed-jobs']->state);
        $this->assertTrue($states['failed-jobs']->since()->isEmpty());
    }

    public function test_slower_pages_are_part_of_the_alert_of_a_full_memory(): void
    {
        $memory = $this->showAlert(HealthMeasure::Memory);
        $pages = $this->showAlert(HealthMeasure::Pages);

        $this->measure(HealthMeasure::Memory, 120);

        $states = $this->states();

        $this->assertTrue($states['pages']->isLedBy(HealthMeasure::Memory));
        $this->assertTrue($states['pages']->leadingAlert()->isEmpty());
        $this->assertSame($memory->id, $states['memory']->leadingAlert()->get()->id);

        $this->dispatch(new IgnoreHealthAlertCommand($memory->id));

        $this->assertSame(HealthStatus::Ignored, $this->states()['pages']->state);
    }

    public function test_a_second_journal_is_the_first_cause_of_what_it_slows_down(): void
    {
        $this->showAlert(HealthMeasure::SecondJournal, 120, new HealthCauseData('Second journal', 'journal-copy'));
        $this->showAlert(HealthMeasure::Memory, 120, new HealthCauseData('Tests', '3 GB'));

        $this->measure(HealthMeasure::SecondJournal, 120, new HealthCauseData('Second journal', 'journal-copy'));

        $causes = $this->states()['memory']->causes;

        $this->assertSame(['Second journal', 'Tests'], array_column($causes, 'name'));
    }

    public function test_a_measure_that_is_no_longer_read_is_left_out(): void
    {
        $this->measure(HealthMeasure::Queue, 10);
        $this->travel(2)->minutes();

        $this->assertSame([], $this->states());
    }

    /**
     * How each measure stands, by the measure.
     *
     * @return array<string, MeasureState>
     */
    private function states(): array
    {
        $states = [];

        foreach ($this->app->make(HealthStateReader::class)->read() as $state) {
            $states[$state->measure()->value] = $state;
        }

        return $states;
    }
}
