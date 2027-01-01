<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ShellJqStarts;
use Tests\Architecture\Support\ShellScript;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A shell script that ships starts jq with no home folder, so jq reads no file of one. Each fault is
 * "<script's path from the project>:line <number>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ShellJqHomeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'shell-jq-home:1';
    }

    #[Override]
    public function fileNames(): array
    {
        return ['*.sh'];
    }

    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ShellJqStarts::SHIPPED);
    }

    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ShellJqStarts.php')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (ShellScript::inCode($path, $file->code) === null || str_starts_with($path, 'domain/') && str_contains($path, '/tests/')) {
            return [];
        }

        return array_map(
            static fn (int $offset): string => "{$path}:line ".(substr_count($file->code, "\n", 0, $offset) + 1),
            ShellJqStarts::withoutSetting($file->code),
        );
    }

    #[Override]
    public function message(): string
    {
        return 'Start jq with '.ShellJqStarts::SETTING.' in front of it: php tools/refactor jq-home --apply.';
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
                $bad = 'tests/Fixtures/ShellJqHomeValidator/bad.sh';

                return [
                    new FixtureCase(
                        'jq started with the home folder of the user fails, also in a pipe',
                        [$bad],
                        ["{$bad}:line 4", "{$bad}:line 5", "{$bad}:line 6"],
                    ),
                    new FixtureCase(
                        'jq started with no home folder passes, and a comment starts nothing',
                        ['tests/Fixtures/ShellJqHomeValidator/good.sh'],
                        [],
                    ),
                ];
            }
        };
    }
}
