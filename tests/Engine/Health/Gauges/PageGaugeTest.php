<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\PageGauge;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Enums\ServedRequestType;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageGauge::class)]
final class PageGaugeTest extends EngineTestCase
{
    public function test_it_reads_the_middle_time_of_the_pages_and_names_the_slowest(): void
    {
        Process::fake();

        $this->serve(ServedRequestType::Page, '/chats/01mak9t9ngjp4gycrpspbv46cq', 1500, 2500);
        $this->serve(ServedRequestType::Page, '/chats/01mak9tmvj8swyg946s5pmxg59', 3000);
        $this->serve(ServedRequestType::Page, '/tasks', 100, 1200);
        $this->serve(ServedRequestType::Program, '/hooks/claude', 9000, 9000, 9000);

        $reading = $this->reading();

        $this->assertSame(1.5, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame('/chats/…', $reading->causes[0]->name);
        $this->assertSame('2.5 s', $reading->causes[0]->value);
    }

    public function test_a_few_requests_say_nothing_of_the_speed(): void
    {
        Process::fake();

        $this->serve(ServedRequestType::Page, '/tasks', 9000, 9000);

        $this->assertSame(0.0, $this->reading()->value);
    }

    public function test_older_requests_are_left_out(): void
    {
        Process::fake();

        $this->serve(ServedRequestType::Page, '/tasks', 9000, 9000, 9000, 9000, 9000);
        $this->travel(6)->minutes();

        $this->assertSame(0.0, $this->reading()->value);
    }

    public function test_a_front_door_that_does_not_answer_counts_from_when_it_was_called(): void
    {
        Process::fake(['*' => Process::describe()->iterations(100)]);

        $gauge = $this->app->make(PageGauge::class);

        $gauge->read();

        $this->travel(30)->seconds();

        $reading = $gauge->read()->get();

        $this->assertEqualsWithDelta(30, $reading->value, 1);
        $this->assertSame(__('core.engine.health.cause.web_app'), $reading->causes[0]->name);
    }

    /**
     * What the gauge reads now.
     */
    private function reading(): HealthReading
    {
        return $this->app->make(PageGauge::class)->read()->get();
    }

    /**
     * Records the requests to the address, each with how long it took.
     */
    private function serve(ServedRequestType $type, string $path, int ...$durations): void
    {
        foreach ($durations as $duration) {
            $data = RecordServedRequestData::new('GET', $path, 200, $duration, type: $type);

            $this->dispatch(new RecordServedRequestCommand($data));
        }
    }
}
