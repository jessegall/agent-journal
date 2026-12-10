<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ShellScript;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The faults of the shell standard in a shell script: a header of at most three lines, a main of named steps called on
 * the last line, no comment longer than three lines, every variable a step sets local, and shell only. Each fault is
 * "<script's path from the project>:<fault>".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ShellScriptValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'shell-scripts:1';
    }

    public function fileNames(): array
    {
        return ['*.sh'];
    }

    public function paths(): array
    {
        return [
            base_path('.docker'),
            base_path('app'),
            base_path('resources'),
            base_path('scripts'),
            base_path('tests'),
            base_path('tools'),
            base_path('enable-updates.sh'),
            base_path('install.sh'),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        $script = ShellScript::inCode($file->path, $file->code);
        $path = substr($file->path, strlen(base_path()) + 1);

        return array_map(fn (string $fault) => "{$path}:{$fault}", $script?->faults() ?? []);
    }

    public function message(): string
    {
        return 'Make each shell script follow the shell standard.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                $bad = 'tests/Deprecated/Fixtures/ShellScriptValidator/bad.sh';

                return [
                    new FixtureCase(
                        'a script with no main, a long comment and a loose variable fails',
                        [$bad],
                        [
                            "{$bad}:has no main function",
                            "{$bad}:does not end with main \"\$@\"",
                            "{$bad}:line 5: a comment longer than 3 lines",
                            "{$bad}:fetch_the_file: name it verb_noun, in lower case, with no articles",
                            "{$bad}:fetch_the_file: sets result, which is not local; declare it local or set it in main",
                        ],
                    ),
                    new FixtureCase('a script of named steps ending in main passes', ['tests/Deprecated/Fixtures/ShellScriptValidator/good.sh'], []),
                ];
            }
        };
    }
}
