<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a frontend function whose body repeats one of the shared modules: the same calls, members and constants in the
 * same order, with its own names left out. Each fact is "path:line<TAB>name<TAB>shared or own<TAB>runs", the runs being
 * the hashes of each five steps in a row.
 *
 * @extends CodeValidator<string>
 */
final readonly class CopiedFunctionValidator extends CodeValidator
{
    /**
     * The folder of the shared modules, from the project's root or a fixture's.
     */
    private const string SHARED_FOLDER = '/shared/';

    /**
     * How many steps in a row are compared at once, so the order of the code counts.
     */
    private const int RUN_LENGTH = 5;

    /**
     * The fewest steps a body has before it is compared: shorter ones say too little.
     */
    private const int FEWEST_STEPS = 40;

    /**
     * The share of the runs of the longer body that both bodies hold, from which one repeats the other.
     */
    private const float LEAST_LIKENESS = 0.8;

    /**
     * A function declaration and its name.
     */
    private const string DECLARATION = '/^[ \t]*(?:export\s+)?(?:async\s+)?function\s+([A-Za-z_$][\w$]*)/m';

    /**
     * A comment or a quoted text, each taken as one step.
     */
    private const string COMMENTS_AND_TEXTS = '~/\*.*?\*/|//[^\n]*|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|`(?:\\\\.|[^`\\\\])*`~s';

    /**
     * One step of the code: a name, a number or a sign.
     */
    private const string STEP = '/[A-Za-z_$][\w$]*|\d[\d_.]*|=>|===|!==|\?\?|\?\.|&&|\|\||[{}()\[\];,.:?<>=+\-*\/!&|%]/';

    /**
     * The words of the language, kept as they are.
     */
    private const array KEYWORDS = [
        'async',
        'await',
        'break',
        'const',
        'continue',
        'else',
        'false',
        'for',
        'function',
        'if',
        'in',
        'let',
        'new',
        'null',
        'of',
        'return',
        'this',
        'true',
        'typeof',
        'undefined',
        'void',
        'while',
    ];

    /**
     * Generated and test folders, which are not written by hand.
     */
    private const array SKIPPED = [
        '/generated/',
        '/actions/',
        '/routes/',
        '/testing/',
        '.test.ts',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'copied-function:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.ts',
            '*.vue',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if ($this->isSkipped($path)) {
            return [];
        }

        $code = $this->scriptOf($file);
        $plain = self::regexReplaceCallback(self::COMMENTS_AND_TEXTS, self::blankedText(...), $code);
        $place = str_contains($path, self::SHARED_FOLDER) ? 'shared' : 'own';

        self::regexMatchAll(self::DECLARATION, $plain, $declarations, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $facts = [];

        foreach ($declarations as $declaration) {
            [$name, $offset] = $declaration[1];
            $steps = $this->stepsOf($this->bodyOf($plain, $offset + strlen($name)));

            if (count($steps) < self::FEWEST_STEPS) {
                continue;
            }

            $line = substr_count($plain, "\n", 0, $offset) + 1;
            $runs = implode(',', $this->runsOf($steps));

            $facts[] = "{$path}:{$line}\t{$name}\t{$place}\t{$runs}";
        }

        return $facts;
    }

    /**
     * Each function outside a shared module, or a second one inside them, whose body repeats a shared one.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $functions = array_map(self::functionOf(...), array_merge([], ...array_values($facts)));
        $shared = array_values(array_filter($functions, static fn (array $function): bool => $function['isShared']));
        $findings = [];

        foreach ($functions as $function) {
            foreach ($shared as $original) {
                if ($this->repeats($function, $original)) {
                    $findings[] = "{$function['place']} {$function['name']} repeats {$original['name']} of {$original['file']}";
                }
            }
        }

        sort($findings);

        return array_values(array_unique($findings));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Use the shared function named on each line, and give it a parameter for what differs, instead of a copy.';
    }

    /**
     * Whether the path lies in a generated or test folder.
     */
    private function isSkipped(string $path): bool
    {
        foreach (self::SKIPPED as $skipped) {
            if (str_contains($path, $skipped)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The script of a component, or the whole of a module.
     */
    private function scriptOf(ParsedFile $file): string
    {
        if (! str_ends_with($file->path, '.vue')) {
            return $file->code;
        }

        self::regexMatch('~<script\b[^>]*>(.*?)</script>~s', $file->code, $script);

        $before = strstr($file->code, $script[1] ?? '', true);
        $lines = substr_count((string) $before, "\n");

        return str_repeat("\n", $lines).($script[1] ?? '');
    }

    /**
     * A comment as blank lines and a quoted text as one step, so lines keep their numbers.
     *
     * @param  array<int, string>  $match
     */
    private static function blankedText(array $match): string
    {
        $lines = str_repeat("\n", substr_count($match[0], "\n"));

        return str_starts_with($match[0], '/') ? $lines : '__text__'.$lines;
    }

    /**
     * The body of the function declared before the offset: what stands between the braces after its parameters and
     * return type.
     */
    private function bodyOf(string $code, int $offset): string
    {
        $open = strpos($code, '(', $offset);

        if ($open === false) {
            return '';
        }

        $position = $this->closingOf($code, $open);
        $start = $this->bodyStartAfter($code, $position + 1);
        $end = $this->closingOf($code, $start);

        return substr($code, $start + 1, $end - $start - 1);
    }

    /**
     * The offset of the bracket that closes the one at the offset.
     */
    private function closingOf(string $code, int $offset): int
    {
        $depth = 0;
        $length = strlen($code);

        for ($position = $offset; $position < $length; $position++) {
            $depth += match ($code[$position]) {
                '(', '{', '[' => 1,
                ')', '}', ']' => -1,
                default => 0,
            };

            if ($depth === 0) {
                return $position;
            }
        }

        return $length;
    }

    /**
     * The offset of the brace that opens the body: an object type in the return type, after a colon or a bar, is skipped.
     */
    private function bodyStartAfter(string $code, int $offset): int
    {
        $length = strlen($code);
        $previous = ')';

        for ($position = $offset; $position < $length; $position++) {
            $character = $code[$position];

            if ($character === '{' && ! in_array($previous, [':', '|', '&', ',', '(', '<', '='], true)) {
                return $position;
            }

            if ($character === '{' || $character === '(' || $character === '[') {
                $position = $this->closingOf($code, $position);
                $character = '}';
            }

            if (trim($character) !== '') {
                $previous = $character;
            }
        }

        return $length;
    }

    /**
     * The steps of the body with its own names left out: a call, a member and a word of the language stay, every other
     * name and every number becomes one step.
     *
     * @param  string  $body
     * @return list<string>
     */
    private function stepsOf(string $body): array
    {
        self::regexMatchAll(self::STEP, $body, $matches);

        $tokens = $matches[0] ?? [];
        $steps = [];

        foreach ($tokens as $index => $token) {
            $steps[] = $this->stepOf($token, $tokens[$index - 1] ?? '', $tokens[$index + 1] ?? '');
        }

        return $steps;
    }

    /**
     * What the token counts as: a call, a member and a word of the language as itself, another name as a name.
     */
    private function stepOf(string $token, string $before, string $after): string
    {
        if (self::regexMatch('/^\d/', $token) === 1) {
            return 'number';
        }

        $isName = self::regexMatch('/^[A-Za-z_$]/', $token) === 1;
        $isKept = $after === '(' || $before === '.' || $before === '?.' || in_array($token, self::KEYWORDS, true);

        return $isName && ! $isKept ? 'name' : $token;
    }

    /**
     * The hash of each run of steps in a row.
     *
     * @param  list<string>  $steps
     * @return list<string>
     */
    private function runsOf(array $steps): array
    {
        $runs = [];
        $last = count($steps) - self::RUN_LENGTH;

        for ($start = 0; $start <= $last; $start++) {
            $run = implode(' ', array_slice($steps, $start, self::RUN_LENGTH));

            $runs[] = hash('crc32b', $run);
        }

        return array_values(array_unique($runs));
    }

    /**
     * The function a fact names.
     *
     * @param  string  $fact
     * @return array{place: string, file: string, name: string, isShared: bool, runs: list<string>}
     */
    private static function functionOf(string $fact): array
    {
        [$place, $name, $where, $runs] = explode("\t", $fact);

        return [
            'place' => $place,
            'file' => explode(':', $place)[0],
            'name' => $name,
            'isShared' => $where === 'shared',
            'runs' => explode(',', $runs),
        ];
    }

    /**
     * Whether the function's body repeats the shared one, which is another function.
     *
     * @param  array{place: string, file: string, name: string, isShared: bool, runs: list<string>}  $function
     * @param  array{place: string, file: string, name: string, isShared: bool, runs: list<string>}  $original
     */
    private function repeats(array $function, array $original): bool
    {
        if ($function['place'] === $original['place'] || $function['file'] === $original['file']) {
            return false;
        }

        $common = count(array_intersect($function['runs'], $original['runs']));
        $more = max(count($function['runs']), count($original['runs']));

        return $more > 0 && $common / $more >= self::LEAST_LIKENESS;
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
                return [
                    new FixtureCase(
                        'a copied composable is found with other names, a different one is not',
                        [
                            'tests/Fixtures/CopiedFunction/shared/useFollowBottom.ts',
                            'tests/Fixtures/CopiedFunction/useStickToEnd.ts',
                            'tests/Fixtures/CopiedFunction/useStoredWidth.ts',
                        ],
                        [
                            'tests/Fixtures/CopiedFunction/useStickToEnd.ts:4 useStickToEnd repeats useFollowBottom of '
                                .'tests/Fixtures/CopiedFunction/shared/useFollowBottom.ts',
                        ],
                    ),
                ];
            }
        };
    }
}
