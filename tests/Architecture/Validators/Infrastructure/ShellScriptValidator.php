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
 * The faults of the shell standard in a shell script: a header of at most three lines, a main of named steps called on
 * the last line, no comment longer than three lines, every variable a step sets local, and shell only. Each fault is
 * "<script's path from the project>:<fault>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ShellScriptValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'shell-scripts:3';
    }

    #[Override]
    public function fileNames(): array
    {
        return ['*.sh', 'pre-commit'];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('.docker'),
            base_path('.githooks'),
            base_path('app'),
            base_path('domain'),
            base_path('installer'),
            base_path('resources'),
            base_path('scripts'),
            base_path('tests'),
            base_path('tools'),
            base_path('install.sh'),
            base_path('update.sh'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $script = ShellScript::inCode($file->path, $file->code);
        $path = substr($file->path, strlen(base_path()) + 1);

        return array_map(fn (string $fault) => "{$path}:{$fault}", $script?->faults() ?? []);
    }

    #[Override]
    public function message(): string
    {
        return 'Make each shell script follow the shell standard.';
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
                $bad = 'tests/Fixtures/ShellScriptValidator/bad.sh';
                $outputs = 'tests/Fixtures/ShellScriptValidator/outputs.sh';
                $temporary = 'tests/Fixtures/ShellScriptValidator/temporary.sh';
                $library = 'tests/Fixtures/ShellScriptValidator/lib/rooms.sh';
                $readers = 'tests/Fixtures/ShellScriptValidator/lib/readers.sh';
                $hook = 'tests/Fixtures/ShellScriptValidator/hooks/pre-commit';

                return [
                    new FixtureCase('a capital set in main is shared', ['tests/Fixtures/ShellScriptValidator/shared.sh'], []),
                    new FixtureCase('other variables are not shared', ['tests/Fixtures/ShellScriptValidator/not-shared.sh'], [
                        'tests/Fixtures/ShellScriptValidator/not-shared.sh:change_value: sets small, which is not local; declare it local or set it in main',
                        'tests/Fixtures/ShellScriptValidator/not-shared.sh:change_value: sets OUTSIDE, which is not local; declare it local or set it in main',
                        'tests/Fixtures/ShellScriptValidator/not-shared.sh:change_value: sets OTHER, which is not local; declare it local or set it in main',
                        'tests/Fixtures/ShellScriptValidator/not-shared.sh:other_value: sets OTHER, which is not local; declare it local or set it in main',
                    ]),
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
                    new FixtureCase(
                        'a commit hook without an extension is judged as a script',
                        [$hook],
                        ["{$hook}:has no main function", "{$hook}:does not end with main \"\$@\""],
                    ),
                    new FixtureCase(
                        'a git command whose failure a quiet grep hides and JSON made of text fail',
                        [$outputs],
                        [
                            "{$outputs}:line 5: check Git's status before searching its output",
                            "{$outputs}:line 6: check Git's status before searching its output",
                            "{$outputs}:line 13: use a JSON encoder instead of text substitution",
                            "{$outputs}:line 14: use a JSON encoder instead of text substitution",
                            "{$outputs}:line 15: use a JSON encoder instead of text substitution",
                            "{$outputs}:line 16: use a JSON encoder instead of text substitution",
                        ],
                    ),
                    new FixtureCase(
                        'jq piped into a reader that can end before it fails, and one that reads it all passes',
                        [$readers],
                        array_map(
                            static fn (int $line): string => "{$readers}:line {$line}: jq's reader may end before jq does; take the first line in jq, with first(...)",
                            [5, 6, 7, 10],
                        ),
                    ),
                    new FixtureCase(
                        'a temporary file without a path fails, and one with a path passes',
                        [$temporary],
                        ["{$temporary}:line 6: name the temporary file under TMPDIR: mktemp \"\${TMPDIR:-/tmp}/journal.XXXXXX\""],
                    ),
                    new FixtureCase(
                        'a library gives back in a name in capitals, and its other variables are local',
                        [$library],
                        ["{$library}:read_room: sets room, which is not local; declare it local or set it in main"],
                    ),
                    new FixtureCase('a git command read first and JSON made by an encoder pass', ['tests/Fixtures/ShellScriptValidator/encoded.sh'], []),
                    new FixtureCase('a script of named steps ending in main passes', ['tests/Fixtures/ShellScriptValidator/good.sh'], []),
                ];
            }
        };
    }
}
