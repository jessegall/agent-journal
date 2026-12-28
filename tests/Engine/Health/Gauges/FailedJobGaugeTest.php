<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\FailedJobGauge;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailedJobGauge::class)]
final class FailedJobGaugeTest extends EngineTestCase
{
    public function test_it_counts_the_failed_jobs_of_the_last_hour_by_their_class_and_shows_nothing_they_hold(): void
    {
        $this->travel(-2)->hours();
        $this->failJob('App\\Jobs\\MakeBackup');

        $this->travelBack();

        foreach (range(1, 6) as $time) {
            $this->failJob('App\\Jobs\\SendMail');
        }

        $this->failJob('App\\Jobs\\MakeBackup');

        $reading = $this->app->make(FailedJobGauge::class)->read()->get();

        $this->assertSame(7.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['SendMail', 'MakeBackup'], array_column($reading->causes, 'name'));
        $this->assertSame(['RuntimeException', 'default'], array_column($reading->causes[0]->facts, 'value'));
        $this->assertStringNotContainsString('private', json_encode($reading, JSON_THROW_ON_ERROR));
    }

    public function test_it_names_nothing_when_no_job_failed(): void
    {
        $this->assertSame([], $this->app->make(FailedJobGauge::class)->read()->get()->causes);
    }

    /**
     * Has a job fail the way a worker of any service writes it down.
     */
    private function failJob(string $class): void
    {
        $payload = json_encode([
            'uuid' => (string) Str::uuid(),
            'displayName' => $class,
            'data' => ['command' => serialize(new Some('private words'))],
        ], JSON_THROW_ON_ERROR);

        $failure = new RuntimeException('private words');

        $this->app->make('queue.failer')->log('redis', 'default', $payload, $failure);
    }
}
