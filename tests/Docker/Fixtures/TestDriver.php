<?php

declare(strict_types=1);

namespace Tests\Docker\Fixtures;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Values\AgentRun;

/**
 * A driver whose one step copies a file into the image, and whose program prints its prompt and relays one hook to
 * the journal, so a test can see the step, the run and the relay reached where they should.
 */
final readonly class TestDriver implements AgentDriver
{
    public const string FILE = '/etc/test-driver/greeting.txt';

    public function name(): string
    {
        return 'journal-agent-test-driver';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/test-driver/Dockerfile';
    }

    public function command(AgentRun $run): array
    {
        return ['sh', '-c', 'printf "%s" "$TEST_PROMPT"; printf "{}" | journal-hook test-driver'];
    }

    public function environment(AgentRun $run): array
    {
        return ['TEST_PROMPT' => $run->prompt];
    }
}
