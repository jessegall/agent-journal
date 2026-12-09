<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ForwardingPipeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A pipe does its one job itself: its handle never only hands the value to a service injected into it and returns the
 * answer. Work two pipelines share is a pipe both list.
 */
final class PipesDoTheirWorkTest extends TestCase
{
    private const string HOW_TO_FIX = 'Move the work into the pipe, one thing per pipe, and remove the service it forwarded to; work two pipelines share is a pipe both list.';

    #[TimeLimit(seconds: 20, reason: 'A cold run, after its scan changed, reads every file of app and the domains once.')]
    public function test_no_pipe_only_forwards_its_value_to_a_service(): void
    {
        $files = DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]);
        $forwarding = ArchitectureTester::findings(ForwardingPipeScan::class, $files);

        $this->assertNoResults($forwarding, self::HOW_TO_FIX);
    }

    public function test_a_pipe_that_only_forwards_is_caught(): void
    {
        $fixture = ParsedFile::fromPath(base_path('tests/Fixtures/Architecture/Pipes/ForwardingPipe.php'));

        $this->assertNotSame([], new ForwardingPipeScan()->collect($fixture));
    }
}
