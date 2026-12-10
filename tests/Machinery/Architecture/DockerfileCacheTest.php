<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\DockerfileCacheValidator;
use Tests\Architecture\TestCase;

/**
 * Every image build keeps its slow steps in Docker's cache: installs carry cache mounts, follow no copy of the whole
 * checkout, and no step runs once a stage holds the code, so a code change only copies the code again. A stage named
 * -sources may gather files by name, as the stage after it compares them by content.
 */
final class DockerfileCacheTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/Architecture/Dockerfiles';

    public function test_no_image_build_breaks_the_cache_of_a_package_install(): void
    {
        $this->assertNoResults($this->faultsOf('install', base_path('.docker')));
    }

    public function test_a_cache_breaking_build_is_caught(): void
    {
        $faults = $this->faultsOf('install', base_path(self::FIXTURES.'/cache-breaking.Dockerfile'));

        $this->assertCount(3, $faults);
    }

    public function test_no_step_runs_once_a_stage_holds_the_code(): void
    {
        $this->assertNoResults($this->faultsOf('after-code', base_path('.docker')));
    }

    public function test_a_step_after_the_code_is_caught(): void
    {
        $faults = $this->faultsOf('after-code', base_path(self::FIXTURES.'/steps-after-code.Dockerfile'));

        $this->assertCount(2, $faults);
    }

    public function test_application_build_copies_only_frontend_inputs_before_vite(): void
    {
        $this->assertNoResults($this->faultsOf('frontend', base_path('.docker/app/Dockerfile')));
    }

    public function test_a_copy_that_includes_skills_and_host_scripts_is_reported(): void
    {
        $fixture = self::FIXTURES.'/frontend-inputs.Dockerfile';

        $found = $this->faultsOf('frontend', base_path($fixture));

        $this->assertSame(["{$fixture}:3"], array_map(fn (string $fault) => explode("\t", $fault)[0], $found));
    }

    /**
     * The faults of one kind under the path, each as "path:line<TAB>kind: fault".
     *
     * @return list<string>
     */
    private function faultsOf(string $kind, string $path): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsByFile(DockerfileCacheValidator::class, [$path]) as $file => $found) {
            $relative = substr($file, strlen(base_path()) + 1);

            foreach ($found as $fault) {
                if (str_contains($fault, "\t{$kind}: ")) {
                    $faults[] = "{$relative}:{$fault}";
                }
            }
        }

        return $faults;
    }
}
