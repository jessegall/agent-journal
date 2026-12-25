<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Architecture\Support\ShellScript;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A shell script calls only functions a script of the project declares, so a renamed function leaves no call behind.
 *
 * @extends CodeValidator<array{path: string, declared: list<string>, called: list<string>}>
 */
final readonly class ShellFunctionCallValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'shell-function-calls:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.sh'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ProjectNameReader::PROJECT_FOLDERS);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ShellScript.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $script = ShellScript::inCode($path, $file->code);

        if ($script === null) {
            return [];
        }

        return [
            [
                'path' => $path,
                'declared' => $script->declaredFunctions(),
                'called' => $script->calledFunctions(),
            ],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $scripts = array_merge(...array_values($facts));
        $declared = array_merge(...array_column($scripts, 'declared'));
        $findings = [];

        foreach ($scripts as $script) {
            foreach (array_diff($script['called'], $declared) as $name) {
                $findings[] = "{$script['path']}: {$name} is declared in no script";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Call the function by the name it is declared with: rename it in every script at once, the fixtures included.';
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
                $folder = 'tests/Fixtures/ShellFunctionCalls';

                return [
                    new FixtureCase(
                        'a call of a function no script declares is found, also inside a quoted text, and a variable in a sum is none',
                        [$folder],
                        [
                            "{$folder}/lamps.sh: find_lamp is declared in no script",
                            "{$folder}/lamps.sh: turn_off is declared in no script",
                        ],
                    ),
                ];
            }
        };
    }
}
