<?php

declare(strict_types=1);

namespace Tests\Docker\Fixtures;

use App\Agents\Drivers\Contracts\AgentDriver;

/**
 * A driver whose one step copies a file into the image, so a test can see the step reached it.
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
}
