<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\FailedJobGauge;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailedJobGauge::class)]
final class FailedJobGaugeTest extends EngineTestCase
{
    public function test_it_counts_the_failed_jobs_of_the_last_hour_by_their_class_and_shows_nothing_they_hold(): void
    {
        $this->mock(FailedJobProviderInterface::class)->shouldReceive('all')->andReturn([
            ...array_fill(0, 6, $this->failed('App\\Jobs\\SendMail', now()->subMinutes(5)->toDateTimeString())),
            $this->failed('App\\Jobs\\MakeBackup', now()->subMinutes(5)->toDateTimeString()),
            $this->failed('App\\Jobs\\MakeBackup', now()->subHours(2)->toDateTimeString()),
        ]);

        $reading = $this->app->make(FailedJobGauge::class)->read()->get();

        $this->assertSame(7.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['SendMail', 'MakeBackup'], array_column($reading->causes, 'name'));
        $this->assertSame(['RuntimeException', 'default'], array_column($reading->causes[0]->facts, 'value'));
        $this->assertStringNotContainsString('private', json_encode($reading, JSON_THROW_ON_ERROR));
    }

    /**
     * A failed job as the list of them holds it.
     */
    private function failed(string $class, string $failedAt): object
    {
        return (object) [
            'payload' => json_encode([
                'displayName' => $class,
                'data' => 'private words',
            ], JSON_THROW_ON_ERROR),
            'queue' => 'default',
            'exception' => 'RuntimeException: private words in /app/file.php',
            'failed_at' => $failedAt,
        ];
    }
}
