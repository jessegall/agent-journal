<?php

declare(strict_types=1);

namespace Tests\Engine\Background;

use App\Engine\Background\Console\BackgroundRunner;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Sleep;
use Tests\Fixtures\BackgroundWork\BackgroundWorkDomain;
use Tests\Fixtures\BackgroundWork\WorkCounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BackgroundRunner::class)]
final class BackgroundRunnerTest extends EngineTestCase
{
    public function test_it_runs_until_the_workers_restart_and_ends_the_work(): void
    {
        Exceptions::fake();
        Sleep::fake();

        $heartbeat = sys_get_temp_dir().'/background-'.uniqid().'/heartbeat';

        config(['journal.worker_heartbeat' => $heartbeat]);

        $counts = $this->app->instance(WorkCounts::class, new WorkCounts());

        $this->runDomain(BackgroundWorkDomain::class);

        $console = $this->app->make(Kernel::class);

        Sleep::whenFakingSleep(static function () use ($counts, $console): void {
            if ($counts->rounds === 3) {
                $console->call('queue:restart');
            }
        });

        $exitCode = $console->call('journal:run-background');

        $this->assertSame([0, 3, 1], [$exitCode, $counts->rounds, $counts->ends]);
        $this->assertFileExists($heartbeat);
    }
}
