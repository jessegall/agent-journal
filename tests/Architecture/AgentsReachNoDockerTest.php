<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Validators\DockerImportValidator;

/**
 * Agents and sessions never reach Docker: a turn runs, ends and stops through its session's driver, which alone knows
 * whether that is a container, so no class of App\Agents or App\Sessions imports from App\Docker.
 */
final class AgentsReachNoDockerTest extends TestCase
{
    public function test_no_agents_or_sessions_class_imports_docker(): void
    {
        $faults = self::validatorFaults(DockerImportValidator::class, 'app/Agents', 'app/Sessions');

        $this->assertNoResults($faults);
    }

    public function test_a_class_that_imports_docker_is_caught(): void
    {
        $findings = self::validatorFindings(DockerImportValidator::class, ['tests/Fixtures/Architecture/DockerImports']);

        $this->assertSame(
            ['tests/Fixtures/Architecture/DockerImports/Agents/StartsContainer.php'],
            array_keys(array_filter($findings)),
        );
    }
}
