<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An image build keeps its slow steps in Docker's cache. Each fault is "line<TAB>kind: fault": "install" for a package
 * install without a cache mount or after the whole checkout was copied, "after-code" for a step that runs in a stage
 * holding the code, and "frontend" for a copy into the frontend-sources stage of more than the frontend's inputs.
 *
 * @extends CodeValidator<string>
 */
final readonly class DockerfileCacheValidator extends CodeValidator
{
    /**
     * The package install.
     */
    private const string PACKAGE_INSTALL = '~\b(?:apt-get install|npm ci|npm install|composer install|go mod download|pip install)\b~';

    /**
     * The whole checkout copy.
     */
    private const string WHOLE_CHECKOUT_COPY = '~^COPY\s+(?:--\S+\s+)*\.\/?\s+\S+~';

    /**
     * The frontend inputs.
     */
    private const array FRONTEND_INPUTS = [
        'package.json',
        'package-lock.json',
        'vite*.ts',
        'tsconfig*.json',
        'resources/js',
        'resources/css',
        'resources/views',
        'domain/*/resources/js',
        'domain/Core/*/resources/js',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'dockerfile-cache:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'Dockerfile',
            '*.Dockerfile',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('.docker'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $instructions = self::instructionsOf($file->code);

        return [
            ...self::installFaults($instructions),
            ...self::stepsAfterCode($instructions),
            ...self::frontendInputs($instructions),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Keep package installs in cache mounts, run no step once a stage holds the code, and copy only the '
            .'frontend inputs into frontend-sources.';
    }

    /**
     * @param  array<int, string>  $instructions
     * @return list<string>
     */
    private static function installFaults(array $instructions): array
    {
        $faults = [];
        $copiedWhole = false;

        foreach ($instructions as $line => $instruction) {
            $copiedWhole = ! str_starts_with($instruction, 'FROM ') && ($copiedWhole
                || self::regexMatch(self::WHOLE_CHECKOUT_COPY, $instruction) === 1);

            if (! str_starts_with($instruction, 'RUN ') || self::regexMatch(self::PACKAGE_INSTALL, $instruction) !== 1) {
                continue;
            }

            if (! str_contains($instruction, '--mount=type=cache')) {
                $faults[] = "{$line}\tinstall: a package install without a cache mount";
            }

            if ($copiedWhole) {
                $faults[] = "{$line}\tinstall: a package install after the whole checkout was copied";
            }
        }

        return $faults;
    }

    /**
     * The steps run in a stage that holds the code, copied whole in it or in a stage it builds on.
     *
     * @param  array<int, string>  $instructions
     * @return list<string>
     */
    private static function stepsAfterCode(array $instructions): array
    {
        $faults = [];
        $holdsCode = [];
        $stage = '';
        $hasCode = false;

        foreach ($instructions as $line => $instruction) {
            if (self::regexMatch('~^FROM\s+(\S+)(?:\s+AS\s+(\S+))?~i', $instruction, $from) === 1) {
                $stage = $from[2] ?? '';
                $hasCode = $holdsCode[$from[1]] ?? false;
            } elseif (self::regexMatch(self::WHOLE_CHECKOUT_COPY, $instruction) === 1) {
                $hasCode = true;
            } elseif (str_starts_with($instruction, 'RUN ') && $hasCode && ! str_ends_with($stage, '-sources')) {
                $faults[] = "{$line}\tafter-code: a step runs in a stage that holds the code";
            }

            $holdsCode[$stage] = $hasCode;
        }

        return $faults;
    }

    /**
     * @param  array<int, string>  $instructions
     * @return list<string>
     */
    private static function frontendInputs(array $instructions): array
    {
        $faults = [];
        $stage = '';

        foreach ($instructions as $line => $instruction) {
            if (self::regexMatch('~^FROM\s+\S+\s+AS\s+(\S+)~i', $instruction, $from) === 1) {
                $stage = $from[1];
            }

            $isCopy = self::regexMatch('~^COPY\s+(?:--\S+\s+)*(.*?)\s+\S+$~', $instruction, $copy) === 1;

            if ($stage !== 'frontend-sources' || str_starts_with($instruction, 'COPY --from=') || ! $isCopy) {
                continue;
            }

            foreach (self::regexSplit('~\s+~', $copy[1]) as $source) {
                if (! in_array($source, self::FRONTEND_INPUTS, true)) {
                    $faults[] = "{$line}\tfrontend: copies {$source} into the frontend build";
                }
            }
        }

        return $faults;
    }

    /**
     * Each instruction of a Dockerfile by the line it starts on, its continued lines joined.
     *
     * @param  string  $code
     * @return array<int, string>
     */
    private static function instructionsOf(string $code): array
    {
        $instructions = [];
        $start = 0;
        $current = '';

        foreach (explode("\n", $code) as $index => $text) {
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

    // ----------[ Tests ]----------

    /**
     * Every image build keeps its slow steps in Docker's cache: installs carry cache mounts, follow no copy of the whole
     * checkout, and no step runs once a stage holds the code, so a code change only copies the code again. A stage named
     * -sources may gather files by name, as the stage after it compares them by content.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('no image build breaks the cache of a package install', ['tests/Fixtures/Architecture/Dockerfiles'], [
                        '3	install: a package install after the whole checkout was copied',
                        '4	install: a package install without a cache mount',
                        '4	install: a package install after the whole checkout was copied',
                        '3	after-code: a step runs in a stage that holds the code',
                        '4	after-code: a step runs in a stage that holds the code',
                        '3	frontend: copies resources into the frontend build',
                        '3	after-code: a step runs in a stage that holds the code',
                        '5	after-code: a step runs in a stage that holds the code',
                        '7	frontend: copies . into the frontend build',
                    ]),
                    new FixtureCase('a cache breaking build is caught', ['tests/Fixtures/Architecture/Dockerfiles'], [
                        '3	install: a package install after the whole checkout was copied',
                        '4	install: a package install without a cache mount',
                        '4	install: a package install after the whole checkout was copied',
                        '3	after-code: a step runs in a stage that holds the code',
                        '4	after-code: a step runs in a stage that holds the code',
                        '3	frontend: copies resources into the frontend build',
                        '3	after-code: a step runs in a stage that holds the code',
                        '5	after-code: a step runs in a stage that holds the code',
                        '7	frontend: copies . into the frontend build',
                    ]),
                    new FixtureCase('no step runs once a stage holds the code', ['tests/Fixtures/Architecture/Dockerfiles'], [
                        '3	install: a package install after the whole checkout was copied',
                        '4	install: a package install without a cache mount',
                        '4	install: a package install after the whole checkout was copied',
                        '3	after-code: a step runs in a stage that holds the code',
                        '4	after-code: a step runs in a stage that holds the code',
                        '3	frontend: copies resources into the frontend build',
                        '3	after-code: a step runs in a stage that holds the code',
                        '5	after-code: a step runs in a stage that holds the code',
                        '7	frontend: copies . into the frontend build',
                    ]),
                    new FixtureCase('a step after the code is caught', ['tests/Fixtures/Architecture/Dockerfiles'], [
                        '3	install: a package install after the whole checkout was copied',
                        '4	install: a package install without a cache mount',
                        '4	install: a package install after the whole checkout was copied',
                        '3	after-code: a step runs in a stage that holds the code',
                        '4	after-code: a step runs in a stage that holds the code',
                        '3	frontend: copies resources into the frontend build',
                        '3	after-code: a step runs in a stage that holds the code',
                        '5	after-code: a step runs in a stage that holds the code',
                        '7	frontend: copies . into the frontend build',
                    ]),
                    new FixtureCase('application build copies only frontend inputs before vite', ['tests/Fixtures/Architecture/Dockerfiles'], [
                        '3	install: a package install after the whole checkout was copied',
                        '4	install: a package install without a cache mount',
                        '4	install: a package install after the whole checkout was copied',
                        '3	after-code: a step runs in a stage that holds the code',
                        '4	after-code: a step runs in a stage that holds the code',
                        '3	frontend: copies resources into the frontend build',
                        '3	after-code: a step runs in a stage that holds the code',
                        '5	after-code: a step runs in a stage that holds the code',
                        '7	frontend: copies . into the frontend build',
                    ]),
                    new FixtureCase('a copy that includes skills and host scripts is reported', ['tests/Fixtures/Architecture/Dockerfiles'], [
                        '3	install: a package install after the whole checkout was copied',
                        '4	install: a package install without a cache mount',
                        '4	install: a package install after the whole checkout was copied',
                        '3	after-code: a step runs in a stage that holds the code',
                        '4	after-code: a step runs in a stage that holds the code',
                        '3	frontend: copies resources into the frontend build',
                        '3	after-code: a step runs in a stage that holds the code',
                        '5	after-code: a step runs in a stage that holds the code',
                        '7	frontend: copies . into the frontend build',
                    ]),
                ];
            }

            /**
             * The fixtures.
             */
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
             * @param  string  $type
             * @param  string  $path
             * @return list<string>
             */
            private function faultsOf(string $type, string $path): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsByFile(DockerfileCacheValidator::class, [$path]) as $file => $found) {
                    $relative = substr($file, strlen(base_path()) + 1);

                    foreach ($found as $fault) {
                        if (str_contains($fault, "\t{$type}: ")) {
                            $faults[] = "{$relative}:{$fault}";
                        }
                    }
                }

                return $faults;
            }
        };
    }
}
