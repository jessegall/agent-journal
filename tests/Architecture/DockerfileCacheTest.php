<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;

/**
 * Every image build keeps its slow steps in Docker's cache: installs carry cache mounts, follow no copy of the whole
 * checkout, and no step runs once a stage holds the code, so a code change only copies the code again. A stage named
 * -sources may gather files by name, as the stage after it compares them by content.
 */
final class DockerfileCacheTest extends TestCase
{
    private const string PACKAGE_INSTALL = '~\b(?:apt-get install|npm ci|npm install|composer install|go mod download|pip install)\b~';

    private const string WHOLE_CHECKOUT_COPY = '~^COPY\s+(?:--\S+\s+)*\.\/?\s+\S+~';

    public function test_no_image_build_breaks_the_cache_of_a_package_install(): void
    {
        $faults = [];

        foreach (File::glob(base_path('.docker/*/Dockerfile')) as $dockerfile) {
            array_push($faults, ...$this->faultsIn($dockerfile));
        }

        $this->assertNoResults($faults);
    }

    public function test_a_cache_breaking_build_is_caught(): void
    {
        $faults = $this->faultsIn(base_path('tests/Fixtures/Architecture/Dockerfiles/cache-breaking.Dockerfile'));

        $this->assertCount(3, $faults);
    }

    public function test_no_step_runs_once_a_stage_holds_the_code(): void
    {
        $faults = [];

        foreach (File::glob(base_path('.docker/*/Dockerfile')) as $dockerfile) {
            array_push($faults, ...$this->stepsAfterCodeIn($dockerfile));
        }

        $this->assertNoResults($faults);
    }

    public function test_a_step_after_the_code_is_caught(): void
    {
        $faults = $this->stepsAfterCodeIn(base_path('tests/Fixtures/Architecture/Dockerfiles/steps-after-code.Dockerfile'));

        $this->assertCount(2, $faults);
    }

    public function test_application_build_copies_only_frontend_inputs_before_vite(): void
    {
        $this->assertNoResults($this->frontendInputsOutsideBuild(base_path('.docker/app/Dockerfile')));
    }

    public function test_a_copy_that_includes_skills_and_host_scripts_is_reported(): void
    {
        $fixture = 'tests/Fixtures/Architecture/Dockerfiles/frontend-inputs.Dockerfile';

        $this->assertSame(["{$fixture}:3 copies resources into the frontend build"], $this->frontendInputsOutsideBuild(
            base_path($fixture),
        ));
    }

    /** @return list<string> */
    private function frontendInputsOutsideBuild(string $dockerfile): array
    {
        $faults = [];
        $stage = '';

        foreach ($this->instructions($dockerfile) as $line => $instruction) {
            if (preg_match('~^FROM\s+\S+\s+AS\s+(\S+)~i', $instruction, $from) === 1) {
                $stage = $from[1];
            }

            if ($stage !== 'frontend-sources' || str_starts_with($instruction, 'COPY --from=')) {
                continue;
            }

            if (preg_match('~^COPY\s+(?:--\S+\s+)*(.*?)\s+\S+$~', $instruction, $copy) !== 1) {
                continue;
            }

            $sources = preg_split('~\s+~', $copy[1]) ?: [];

            foreach ($sources as $source) {
                if (self::isFrontendContextInput($source)) {
                    continue;
                }

                $where = str_replace(base_path().'/', '', $dockerfile).':'.$line;
                $faults[] = "{$where} copies {$source} into the frontend build";
            }
        }

        return $faults;
    }

    private static function isFrontendContextInput(string $source): bool
    {
        return in_array($source, [
            'package.json',
            'package-lock.json',
            'vite*.ts',
            'tsconfig*.json',
            'scripts/check-domain-imports.mjs',
            'resources/js',
            'resources/css',
            'resources/views',
            'domain/*/resources/js',
        ], true);
    }

    /**
     * The steps run in a stage that holds the code, copied whole in it or in a stage it builds on.
     *
     * @return list<string>
     */
    private function stepsAfterCodeIn(string $dockerfile): array
    {
        $faults = [];
        $holdsCode = [];
        $stage = '';
        $hasCode = false;

        foreach ($this->instructions($dockerfile) as $line => $instruction) {
            if (preg_match('~^FROM\s+(\S+)(?:\s+AS\s+(\S+))?~i', $instruction, $from) === 1) {
                $stage = $from[2] ?? '';
                $hasCode = $holdsCode[$from[1]] ?? false;
            } elseif (preg_match(self::WHOLE_CHECKOUT_COPY, $instruction) === 1) {
                $hasCode = true;
            } elseif (str_starts_with($instruction, 'RUN ') && $hasCode && ! str_ends_with($stage, '-sources')) {
                $where = str_replace(base_path().'/', '', $dockerfile).':'.$line;
                $faults[] = "{$where}: a step runs in a stage that holds the code";
            }

            $holdsCode[$stage] = $hasCode;
        }

        return $faults;
    }

    /**
     * @return list<string>
     */
    private function faultsIn(string $dockerfile): array
    {
        $faults = [];
        $copiedWhole = false;

        foreach ($this->instructions($dockerfile) as $line => $instruction) {
            $where = str_replace(base_path().'/', '', $dockerfile).':'.$line;
            $copiedWhole = ! str_starts_with($instruction, 'FROM ') && ($copiedWhole
                || preg_match(self::WHOLE_CHECKOUT_COPY, $instruction) === 1);

            if (! str_starts_with($instruction, 'RUN ') || preg_match(self::PACKAGE_INSTALL, $instruction) !== 1) {
                continue;
            }

            if (! str_contains($instruction, '--mount=type=cache')) {
                $faults[] = "{$where}: a package install without a cache mount";
            }

            if ($copiedWhole) {
                $faults[] = "{$where}: a package install after the whole checkout was copied";
            }
        }

        return $faults;
    }

    /**
     * Each instruction of a Dockerfile by the line it starts on, its continued lines joined.
     *
     * @return array<int, string>
     */
    private function instructions(string $dockerfile): array
    {
        $instructions = [];
        $start = 0;
        $current = '';

        foreach (explode("\n", File::get($dockerfile)) as $index => $text) {
            if ($current === '') {
                $start = $index + 1;
            }

            $current .= ' '.rtrim(rtrim($text), '\\');

            if (! str_ends_with(rtrim($text), '\\')) {
                $instructions[$start] = trim($current);
                $current = '';
            }
        }

        return array_filter(
            $instructions,
            fn (string $instruction) => $instruction !== '' && ! str_starts_with($instruction, '#'),
        );
    }
}
