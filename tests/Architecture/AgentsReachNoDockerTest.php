<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Support\ScanCache\DomainFileReader;

/**
 * Agents and sessions never reach Docker: a turn runs, ends and stops through its session's driver, which alone knows
 * whether that is a container, so no class of App\Agents or App\Sessions imports from App\Docker.
 */
final class AgentsReachNoDockerTest extends TestCase
{
    private const string DOCKER_IMPORT = '/^use App\\\\Docker\\\\/m';

    public function test_no_agents_or_sessions_class_imports_docker(): void
    {
        $files = DomainFileReader::in([app_path('Agents'), app_path('Sessions')]);

        $this->assertNoResults($this->dockerImportersAmong($files));
    }

    public function test_a_class_that_imports_docker_is_caught(): void
    {
        $files = DomainFileReader::in([base_path('tests/Fixtures/Architecture/DockerImports')]);

        $this->assertSame(['tests/Fixtures/Architecture/DockerImports/Agents/StartsContainer.php'], $this->dockerImportersAmong($files));
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private function dockerImportersAmong(array $files): array
    {
        $importers = array_filter($files, $this->importsDocker(...));

        return array_values(array_map(fn (string $file) => str_replace(base_path().'/', '', $file), $importers));
    }

    private function importsDocker(string $file): bool
    {
        return preg_match(self::DOCKER_IMPORT, (string) file_get_contents($file)) === 1;
    }
}
