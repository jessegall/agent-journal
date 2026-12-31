<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Updates\OutdatedJobRetrier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(OutdatedJobRetrier::class)]
#[WritesRecords('A job fails like this only in a worker of the version before, which no test runs.')]
final class OutdatedJobRetrierTest extends EngineTestCase
{
    public function test_the_end_of_an_update_queues_the_jobs_an_older_worker_could_not_read(): void
    {
        $this->failedJob('Error: Cannot create dynamic property Some\Job::$isNew in CallQueuedHandler.php:113');
        $this->failedJob('ErrorException: The script tried to access a property on an incomplete object.');
        $other = $this->failedJob('RuntimeException: The provider gave no answer.');

        $this->artisan('journal:update-reported')->assertSuccessful();

        $this->assertSame([$other], DB::table('failed_jobs')->pluck('uuid')->all());
    }

    public function test_a_job_that_failed_long_ago_stays_as_it_is(): void
    {
        $this->failedJob('Error: Cannot create dynamic property Some\Job::$isNew');
        $this->travel(2)->hours();

        $this->app->make(OutdatedJobRetrier::class)->retry();

        $this->assertSame(1, DB::table('failed_jobs')->count());
    }

    /**
     * Keeps a failed job with the report, and gives its id.
     */
    private function failedJob(string $report): string
    {
        $id = (string) Str::uuid();

        DB::table('failed_jobs')->insert([
            'uuid' => $id,
            'connection' => 'sync',
            'queue' => 'default',
            'payload' => json_encode(['uuid' => $id, 'displayName' => 'Some\Job', 'attempts' => 3], JSON_THROW_ON_ERROR),
            'exception' => $report,
            'failed_at' => now(),
        ]);

        return $id;
    }
}
