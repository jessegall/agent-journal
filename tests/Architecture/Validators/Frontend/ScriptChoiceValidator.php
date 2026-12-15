<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A script never decides what a choice on a screen does: it reads no row's or key's own key from a screen's answer and
 * compares no choice, as the backend names the action and the menu library runs it. Each fault is "<path>:<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ScriptChoiceValidator extends CodeValidator
{
    /**
     * The menu library, which reads the answer to run the action it names.
     */
    private const string LIBRARY = 'resources/terminal/lib/menu.sh';

    /**
     * The ways a script reads or compares the choice made on a screen.
     *
     * @var list<string>
     */
    private const array CHOICE_READS = [
        "jq -r '.key",
        '[ "$choice" =',
        'case "$choice" in',
        'case "$chosen" in',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'script-choices:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.sh',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('install.sh'),
            base_path('installer'),
            base_path('resources/terminal'),
            base_path('resources/host-scripts'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if ($path === self::LIBRARY) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $readsChoice = self::readsChoice($line);

            if ($readsChoice) {
                $lineNumber = $index + 1;

                $faults[] = "{$path}:{$lineNumber}";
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
        return 'Let the backend name what a row or key does and run it through the menu library; a script never reads or compares the choice made on a screen.';
    }

    /**
     * Whether a line of a script reads or compares the choice made on a screen.
     */
    private static function readsChoice(string $line): bool
    {
        foreach (self::CHOICE_READS as $read) {
            if (str_contains($line, $read)) {
                return true;
            }
        }

        return false;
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
                $folder = 'tests/Fixtures/ScriptChoiceValidator';

                return [
                    new FixtureCase(
                        'a script that decides what a choice does fails',
                        [
                            "{$folder}/bad.sh",
                        ],
                        [
                            "{$folder}/bad.sh:5",
                            "{$folder}/bad.sh:6",
                        ],
                    ),
                    new FixtureCase(
                        'a script that lets the menu library run the action passes',
                        [
                            "{$folder}/good.sh",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
