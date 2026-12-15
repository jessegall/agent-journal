<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The places the shell code runs awk: a line of a shell script that calls it outside quotes and comments, and an awk
 * program in a file of its own. Shell code is written in sh and jq. Each fault is "<path from the project>:<fault>".
 *
 * @extends CodeValidator<string>
 */
final readonly class AwkUseValidator extends CodeValidator
{
    /**
     * A call of awk, gawk, mawk or nawk after the unquoted code before it; a # that starts a word starts a comment.
     */
    private const string AWK_CALL = <<<'PATTERN'
~^(?:[^'"#]|(?<=\S)\#|'[^']*'|"(?:[^"\\]|\\.)*")*?(?<![\w.-])[gmn]?awk(?![\w.-])~
PATTERN;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'awk-use:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.sh',
            '*.awk',
            'pre-commit',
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (str_ends_with($file->path, '.awk')) {
            return [
                "{$path}:an awk program; write it in sh or jq",
            ];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            if (self::regexMatch(self::AWK_CALL, $line) === 1) {
                $faults[] = "{$path}:line ".($index + 1).': runs awk; write it in sh or jq';
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write shell code in sh and jq: no script runs awk, and no awk program stands in a file.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $bad = 'tests/Fixtures/AwkUseValidator/bad.sh';
                $program = 'tests/Fixtures/AwkUseValidator/columns.awk';

                return [
                    new FixtureCase(
                        'a script that runs awk fails on each line that calls it',
                        [
                            $bad,
                        ],
                        [
                            "{$bad}:line 5: runs awk; write it in sh or jq",
                            "{$bad}:line 9: runs awk; write it in sh or jq",
                        ],
                    ),
                    new FixtureCase(
                        'an awk program in a file of its own fails',
                        [
                            $program,
                        ],
                        [
                            "{$program}:an awk program; write it in sh or jq",
                        ],
                    ),
                    new FixtureCase('awk named in a comment or a quoted text passes', ['tests/Fixtures/AwkUseValidator/good.sh'], []),
                ];
            }
        };
    }
}
