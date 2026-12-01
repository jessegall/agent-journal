<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * The agent daemon hands each session network a small subnet from a pool of its own, so many sessions can live at once;
 * Docker's default pools run out after about 30 networks and every start after that fails.
 */
final class ComposeAgentDaemonPoolTest extends TestCase
{
    private const string POOL_FLAG = '--default-address-pool=';

    private const string NO_POOL = 'agent-docker names no address pool of its own';

    public function test_the_agent_daemon_names_its_own_address_pool(): void
    {
        $this->assertSame([], $this->faultsIn(base_path('compose.yaml')));
    }

    public function test_an_agent_daemon_on_the_default_pools_is_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Compose/agent-daemon-default-pools.yaml');

        $this->assertSame([self::NO_POOL], $this->faultsIn($fixture));
    }

    /**
     * @return list<string>
     */
    private function faultsIn(string $composeFile): array
    {
        /** @var array{services: array<string, array{command?: list<string>}>} $compose */
        $compose = Yaml::parse(File::get($composeFile));
        $command = $compose['services']['agent-docker']['command'] ?? [];
        $pools = array_filter($command, fn (string $part) => str_starts_with($part, self::POOL_FLAG));

        return $pools === [] ? [self::NO_POOL] : [];
    }
}
