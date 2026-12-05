<?php

declare(strict_types=1);

namespace Tests\Wire\Drivers;

use App\Drivers\Codex\CodexDriver;
use App\Drivers\Dtos\AgentRun;
use PHPUnit\Framework\TestCase;

final class CodexDriverTest extends TestCase
{
    public function test_a_codex_helper_gets_the_boost_server_in_its_launch_settings(): void
    {
        $driver = new CodexDriver;
        $run = new AgentRun('gpt-6.2-sol', 'medium', 'Read the docs', 'codex', 'agent', false, 'session');

        $command = $driver->command($run);

        $this->assertContains('mcp_servers.laravel-boost.url="http://journal:54700/agent/mcp/boost"', $command);
        $this->assertContains('mcp_servers.laravel-boost.bearer_token_env_var="JOURNAL_TOKEN"', $command);
    }
}
