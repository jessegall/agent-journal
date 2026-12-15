<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The menu library never decides what a key does: outside the functions that read a key and name it, neither its loop
 * nor the screen state compares the key read with a key's name, as the screen's bindings say what each key does. Each
 * fault is "<path>:<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ScriptKeyValidator extends CodeValidator
{
    /**
     * The names the loop reads beside the keys, which no screen binds: a tenth of a second without a key, and Ctrl+C,
     * which stops the script.
     *
     * @var list<string>
     */
    private const array LOOP_SIGNALS = [
        'idle',
        'interrupt',
    ];

    /**
     * What the screen state takes in place of a key: its first state and a screen read again.
     *
     * @var list<string>
     */
    private const array STATE_STEPS = [
        'init',
        'reload',
    ];

    /**
     * The starts of a key's name that say text was typed or pasted, which goes into the field the cursor is on.
     *
     * @var list<string>
     */
    private const array TEXT_PREFIXES = [
        'text:',
        'paste:',
    ];

    /**
     * The start of the names of the functions that read a key and name it.
     */
    private const string KEY_READER = 'menu_read_';

    /**
     * A function's declaration in a script, its name the first group.
     */
    private const string FUNCTION_DECLARATION = '/^([a-z_]+)\(\)\s*[{(]/';

    /**
     * A case over the key read.
     */
    private const string KEY_CASE = '/\bcase\s+"\$key"\s+in\b/';

    /**
     * A case over anything, opened on its line.
     */
    private const string ANY_CASE = '/\bcase\s.*\sin\s*$/';

    /**
     * The end of a case.
     */
    private const string CASE_END = '/^\s*esac\b/';

    /**
     * An arm of a case: its patterns, words or quoted texts apart by a bar, the first group.
     */
    private const string CASE_ARM = '/^\s*((?:[\w+:*.-]+|\'[^\']*\'|"[^"]*")(?:\s*\|\s*(?:[\w+:*.-]+|\'[^\']*\'|"[^"]*"))*)\)/';

    /**
     * A test of the key read in a script, the name it is compared with the first group.
     */
    private const string SHELL_TEST = '/"\$key"\s*!?==?\s*["\']?([^\s"\'\]]+)/';

    /**
     * A comparison of the key read in the screen state, with the name on its right or on its left.
     */
    private const string JQ_COMPARISON = '/\$key\s*[!=]=\s*"([^"]*)"|"([^"]*)"\s*[!=]=\s*\$key/';

    /**
     * A test of the start, end or part of the key read in the screen state, the text tested the first group.
     */
    private const string JQ_TEST = '/\$key\s*\|\s*(?:startswith|endswith|test|contains)\("([^"]*)"\)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'script-keys:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'menu.sh',
            'menu-state.jq',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/terminal/lib/menu.sh'),
            base_path('resources/terminal/menu-state.jq'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $lines = explode("\n", $file->code);

        $lineNumbers = str_ends_with($path, '.jq') ? self::stateFaultsOf($lines) : self::scriptFaultsOf($lines);

        return array_map(static fn (int $lineNumber): string => "{$path}:{$lineNumber}", $lineNumbers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let the screen say what a key does: give the key a binding in the menu class, and let the menu library only name the key it read and apply the binding\'s action.';
    }

    /**
     * The numbers of the lines of the screen state that compare the key read with a key's name.
     *
     * @param  list<string>  $lines
     * @return list<int>
     */
    private static function stateFaultsOf(array $lines): array
    {
        $faults = [];

        foreach ($lines as $index => $line) {
            self::regexMatchAll(self::JQ_COMPARISON, $line, $comparisons);
            self::regexMatchAll(self::JQ_TEST, $line, $tests);

            $compared = array_filter([...$comparisons[1], ...$comparisons[2]], self::isNamed(...));
            $comparedNames = array_diff($compared, self::STATE_STEPS);
            $testedNames = array_diff($tests[1], self::TEXT_PREFIXES);

            if ($comparedNames !== [] || $testedNames !== []) {
                $faults[] = $index + 1;
            }
        }

        return $faults;
    }

    /**
     * The numbers of the lines of the script that compare the key read with a key's name, outside the functions that
     * read a key.
     *
     * @param  list<string>  $lines
     * @return list<int>
     */
    private static function scriptFaultsOf(array $lines): array
    {
        $faults = [];
        $function = '';
        $depth = 0;

        foreach ($lines as $index => $line) {
            $isDeclaration = self::regexMatch(self::FUNCTION_DECLARATION, $line, $declaration) === 1;

            if ($isDeclaration) {
                $function = $declaration[1];
            }

            $isComment = str_starts_with(ltrim($line), '#');
            $isReader = str_starts_with($function, self::KEY_READER);
            $opensKeyCase = self::regexMatch(self::KEY_CASE, $line) === 1;

            if ($isComment || $isReader) {
                continue;
            }

            if ($opensKeyCase) {
                $depth = 1;

                continue;
            }

            $depth = self::depthAfter($line, $depth);

            $names = [
                ...self::armNamesOf($line, $depth),
                ...self::testedNamesOf($line),
            ];

            $keyNames = array_diff($names, self::LOOP_SIGNALS);

            if ($keyNames !== []) {
                $faults[] = $index + 1;
            }
        }

        return $faults;
    }

    /**
     * How deep the line leaves the cases inside a case over the key: 1 directly in it, 0 outside it.
     */
    private static function depthAfter(string $line, int $depth): int
    {
        $opensCase = self::regexMatch(self::ANY_CASE, $line) === 1;
        $closesCase = self::regexMatch(self::CASE_END, $line) === 1;

        if ($depth === 0) {
            return 0;
        }

        if ($opensCase) {
            return $depth + 1;
        }

        if ($closesCase) {
            return $depth - 1;
        }

        return $depth;
    }

    /**
     * The names an arm of a case over the key compares it with; none for any other line.
     *
     * @param  string  $line
     * @param  int  $depth
     * @return list<string>
     */
    private static function armNamesOf(string $line, int $depth): array
    {
        $arm = [];
        $isArm = $depth === 1 && self::regexMatch(self::CASE_ARM, $line, $arm) === 1;

        if (! $isArm) {
            return [];
        }

        $patterns = explode('|', $arm[1]);

        return array_map(static fn (string $pattern): string => trim($pattern, " \"'"), $patterns);
    }

    /**
     * Whether a side of a comparison was matched, as the side not taken matches nothing.
     */
    private static function isNamed(string $name): bool
    {
        return $name !== '';
    }

    /**
     * The names a test in the line compares the key with.
     *
     * @param  string  $line
     * @return list<string>
     */
    private static function testedNamesOf(string $line): array
    {
        self::regexMatchAll(self::SHELL_TEST, $line, $tests);

        return $tests[1];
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
                $folder = 'tests/Fixtures/ScriptKeyValidator';

                return [
                    new FixtureCase(
                        'a loop that decides what a key does fails',
                        [
                            "{$folder}/bad.sh",
                        ],
                        [
                            "{$folder}/bad.sh:8",
                            "{$folder}/bad.sh:11",
                        ],
                    ),
                    new FixtureCase(
                        'a screen state that decides what a key does fails',
                        [
                            "{$folder}/bad.jq",
                        ],
                        [
                            "{$folder}/bad.jq:3",
                            "{$folder}/bad.jq:4",
                        ],
                    ),
                    new FixtureCase(
                        'a library that only names the key and applies its binding passes',
                        [
                            "{$folder}/good.sh",
                            "{$folder}/good.jq",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
