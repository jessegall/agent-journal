<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ShellScript;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every container, network and volume a script of the journal makes carries the installation label, and every container
 * has a cap on its log; a removed container takes its nameless volumes. Each fault is
 * "<script's path from the project>:<line>: <what it lacks>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ScriptDockerMarksValidator extends CodeValidator
{
    private const array LABEL_MARKS = ['print_installation_label', 'journal.installation='];

    /**
     * The options that cap a log or keep none; the limits of a try hold one of them.
     */
    private const array CAP_MARKS = ['--log-driver', '--log-opt', '$TRY_LIMITS', '$TRY_DATABASE_LIMITS'];

    private const array PROGRAMS = ['docker', 'try_docker'];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'script-docker-marks:2';
    }

    #[Override]
    public function fileNames(): array
    {
        return ['*.sh'];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('.docker'),
            base_path('app'),
            base_path('domain'),
            base_path('installer'),
            base_path('resources'),
            base_path('scripts'),
            base_path('install.sh'),
            base_path('update.sh'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $script = ShellScript::inCode($file->path, $file->code);
        $path = substr($file->path, strlen(base_path()) + 1);
        $faults = [];

        foreach ($script?->commands() ?? [] as [$line, $command, $step]) {
            if (self::keepsVolumes($command)) {
                $faults[] = "{$path}:{$line}: container removed without its nameless volumes";
            }

            $made = self::madeBy($command);

            if ($made === '') {
                continue;
            }

            // Options gathered with set stand earlier in the same step.
            $given = str_contains($command, '"$@"') ? $step : $command;

            if (! array_any(self::LABEL_MARKS, static fn (string $mark): bool => str_contains($given, $mark))) {
                $faults[] = "{$path}:{$line}: {$made} without the installation label";
            }

            $hasCap = array_any(self::CAP_MARKS, static fn (string $mark): bool => str_contains($given, $mark));

            if ($made === 'container' && ! $hasCap) {
                $faults[] = "{$path}:{$line}: container without a log cap";
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Give what a script makes in Docker --label "$(print_installation_label)", and a container a log cap.';
    }

    /**
     * Whether the command removes a container and leaves its nameless volumes behind.
     */
    private static function keepsVolumes(string $command): bool
    {
        $words = array_values(array_filter(explode(' ', $command)));

        foreach ($words as $index => $word) {
            $isDocker = in_array(ltrim($word, '$(!"\''), self::PROGRAMS, true);

            if ($isDocker && ($words[$index + 1] ?? '') === 'rm') {
                return ! in_array('--volumes', $words, true) && ! in_array('-v', $words, true);
            }
        }

        return false;
    }

    /**
     * What the command makes in Docker: a container, a network, a volume, or nothing.
     */
    private static function madeBy(string $command): string
    {
        $words = array_values(array_filter(explode(' ', $command)));

        foreach ($words as $index => $word) {
            if (! in_array(ltrim($word, '$(!"\''), self::PROGRAMS, true)) {
                continue;
            }

            $verb = $words[$index + 1] ?? '';

            if ($verb === 'run' || $verb === 'create') {
                return 'container';
            }

            if (($verb === 'network' || $verb === 'volume') && ($words[$index + 2] ?? '') === 'create') {
                return $verb;
            }
        }

        return '';
    }

    // ----------[ Tests ]----------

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
                $script = 'tests/Fixtures/Architecture/DockerMarks/unmarked.sh';

                return [
                    new FixtureCase('a container, network or volume without its marks is caught', [$script], [
                        "{$script}:5: container without the installation label",
                        "{$script}:6: container without a log cap",
                        "{$script}:7: network without the installation label",
                        "{$script}:8: volume without the installation label",
                        "{$script}:10: container removed without its nameless volumes",
                    ]),
                ];
            }
        };
    }
}
