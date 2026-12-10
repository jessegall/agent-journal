<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ComposeAgentDaemonSubnetValidator;

/**
 * The agent daemon hands each session network a small subnet from an address range of its own, so many sessions can
 * live at once; Docker's default ranges run out after about 30 networks and every start after that fails.
 */
final class ComposeAgentDaemonSubnetsTest extends TestCase
{
    private const string NO_SUBNETS = 'agent-docker names no address range of its own';

    public function test_the_agent_daemon_names_its_address_range(): void
    {
        $this->assertSame([], ArchitectureTester::findingsOf(ComposeAgentDaemonSubnetValidator::class));
    }

    public function test_an_agent_daemon_on_the_default_ranges_is_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Compose/agent-daemon-default-subnets.yaml');
        $found = ArchitectureTester::findings(ComposeAgentDaemonSubnetValidator::class, [$fixture]);

        $this->assertSame([self::NO_SUBNETS], $found);
    }
}
