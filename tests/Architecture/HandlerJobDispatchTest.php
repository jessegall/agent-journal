<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandlerJobDispatchScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class HandlerJobDispatchTest extends TestCase
{
    public function test_a_dispatcher_and_a_direct_job_dispatch_are_found(): void
    {
        $path = base_path('tests/Fixtures/HandlerJobs/Commands/StopSessionHandler.php');

        $this->assertSame([13, 17], ArchitectureTester::findings(HandlerJobDispatchScan::class, [$path]));
    }

    #[TimeLimit(seconds: 60, reason: 'Reads every production command handler through the scan cache.')]
    public function test_handlers_yield_jobs_after_commit(): void
    {
        $findings = ArchitectureTester::findingsInFolders(HandlerJobDispatchScan::class, [app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults(array_filter($findings), 'Yield the job in AfterCommit.');
    }
}
