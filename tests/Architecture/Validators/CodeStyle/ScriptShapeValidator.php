<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Blocks of statements the frontend repeats. A fact is the shape of one list of at least three statements with at
 * least thirty words, the same shape wherever the identifiers differ, found in a Vue script or a composable. A
 * finding is the places that share one shape.
 *
 * @extends CodeValidator<array{line: int, shape: string}>
 */
final readonly class ScriptShapeValidator extends CodeValidator
{
    /**
     * The min statements.
     */
    private const int MIN_STATEMENTS = 3;

    /**
     * The min tokens.
     */
    private const int MIN_TOKENS = 30;

    /**
     * The shell.
     */
    private const string SHELL = 'resources/js';

    /**
     * The left out.
     */
    private const array LEFT_OUT = [
        'generated',
        'actions',
        'routes',
        'node_modules',
    ];

    /**
     * The keywords.
     */
    private const array KEYWORDS = [
        'const',
        'let',
        'var',
        'function',
        'return',
        'if',
        'else',
        'for',
        'while',
        'do',
        'switch',
        'case',
        'default',
        'break',
        'continue',
        'throw',
        'try',
        'catch',
        'finally',
        'new',
        'typeof',
        'instanceof',
        'in',
        'of',
        'await',
        'async',
        'yield',
        'class',
        'extends',
        'import',
        'export',
        'void',
        'delete',
        'this',
        'null',
        'true',
        'false',
        'super',
    ];

    /**
     * The block after.
     */
    private const array BLOCK_AFTER = [
        ')',
        '=>',
        ';',
        '{',
        '}',
        'else',
        'try',
        'finally',
        'do',
    ];

    /**
     * The starts again.
     */
    private const array STARTS_AGAIN = [
        '.',
        '?.',
        ',',
        ')',
        ']',
        '}',
        '?',
        ':',
        '&&',
        '||',
        '??',
        '+',
        '-',
        '*',
        '/',
        '%',
        '=',
        '=>',
        '|',
        '&',
        '^',
        'else',
        'catch',
        'finally',
        'as',
        'satisfies',
        'instanceof',
        '(',
        '[',
        ';',
    ];

    /**
     * The unfinished after.
     */
    private const array UNFINISHED_AFTER = [
        ',',
        '=',
        '+',
        '-',
        '*',
        '/',
        '%',
        '&',
        '|',
        '^',
        '?',
        ':',
        '.',
        '=>',
        '&&',
        '||',
        '??',
        '?.',
        '...',
        '(',
        '[',
        '{',
        '!',
        '<',
        'typeof',
        'new',
        'await',
        'else',
        'extends',
        'in',
        'of',
    ];

    /**
     * The script block.
     */
    private const string SCRIPT_BLOCK = '~<script\b[^>]*>(.*?)</script>~s';

    /**
     * The token.
     */
    private const string TOKEN = '~//[^\n]*|/\*.*?\*/|"(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\''
        .'|`(?:\\\\.|[^`\\\\])*`'
        .'|(?<![\w$)\]])(?<![\w$)\]]\s)/(?![/*])(?:\\\\.|\[(?:\\\\.|[^\]\\\\\n])*\]|[^/\\\\\n\[])+/[a-z]*'
        .'|\d[\w.]*|[A-Za-z_$][\w$]*|=>|\?\?|\?\.|\.\.\.|===|!==|&&|\|\||\S~s';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'script-shapes:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
            'use*.ts',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path(self::SHELL),
            ...self::pathsMatching(base_path('domain/*/resources/js')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::isLeftOut($file->path)) {
            return [];
        }

        $shapes = [];

        foreach (self::scriptsOf($file) as [$script, $base]) {
            array_push($shapes, ...self::shapesIn($file->code, $script, $base));
        }

        return $shapes;
    }

    /**
     * @param  array<string, list<array{line: int, shape: string}>>  $facts
     * @return list<list<string>> the places of each shape that more than one file holds
     */
    #[Override]
    public function validate(array $facts): array
    {
        ksort($facts);

        $byShape = [];

        foreach ($facts as $path => $blocks) {
            $relative = self::relative($path);

            foreach ($blocks as $block) {
                $byShape[$block['shape']][$relative] ??= $relative.':'.$block['line'];
            }
        }

        $shared = array_filter($byShape, fn (array $locations) => count($locations) > 1);

        return array_values(array_map(array_values(...), $shared));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Move the statements that several frontend files repeat into one composable.';
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isLeftOut(string $path): bool
    {
        if (str_ends_with($path, '.test.ts') || str_ends_with($path, '.d.ts')) {
            return true;
        }

        $normal = str_replace('\\', '/', $path);
        $start = strrpos($normal, self::SHELL.'/');
        $inside = $start === false ? self::relative($normal) : substr($normal, $start + strlen(self::SHELL) + 1);
        $folders = array_slice(explode('/', $inside), 0, -1);

        return array_intersect($folders, self::LEFT_OUT) !== [];
    }

    /**
     * @param  string  $path
     * @return string
     */
    private static function relative(string $path): string
    {
        $prefix = base_path().'/';

        if (str_starts_with($path, $prefix)) {
            return substr($path, strlen($prefix));
        }

        return $path;
    }

    /**
     * @param  ParsedFile  $file
     * @return list<array{string, int}> the text of each script and where it starts in the file
     */
    private static function scriptsOf(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, '.vue')) {
            return [
                [
                    $file->code,
                    0,
                ],
            ];
        }

        self::regexMatchAll(self::SCRIPT_BLOCK, $file->code, $blocks, PREG_OFFSET_CAPTURE);

        return array_values(array_map(static fn (array $block) => [
            (string) $block[0],
            (int) $block[1],
        ], $blocks[1]));
    }

    /**
     * @param  string  $code
     * @param  string  $script
     * @param  int  $base
     * @return list<array{line: int, shape: string}>
     */
    private static function shapesIn(string $code, string $script, int $base): array
    {
        $tokens = self::tokensOf($script);
        $pairs = self::pairsOf($tokens);

        $ranges = [[
            0,
            count($tokens),
        ]];

        foreach ($pairs as $open => $close) {
            if (self::opensBlock($tokens, $open)) {
                $ranges[] = [
                    $open + 1,
                    $close,
                ];
            }
        }

        $shapes = [];

        foreach ($ranges as [$from, $to]) {
            $shape = self::shapeOf($tokens, $pairs, $from, $to);

            if ($shape !== null) {
                $line = 1 + substr_count($code, "\n", 0, $base + $shape['start']);

                $shapes[] = [
                    'line' => $line,
                    'shape' => $shape['shape'],
                ];
            }
        }

        return $shapes;
    }

    /**
     * @param  string  $script
     * @return list<array{raw: string, word: string, start: int, newline: bool}>
     */
    private static function tokensOf(string $script): array
    {
        self::regexMatchAll(self::TOKEN, $script, $found, PREG_OFFSET_CAPTURE);

        $tokens = [];
        $end = 0;

        foreach ($found[0] as [$raw, $start]) {
            if (str_starts_with($raw, '//') || str_starts_with($raw, '/*')) {
                continue;
            }

            $gap = substr($script, $end, $start - $end);
            $word = self::wordOf($raw);

            $tokens[] = [
                'raw' => $raw,
                'word' => $word,
                'start' => $start,
                'newline' => str_contains($gap, "\n"),
            ];

            $end = $start + strlen($raw);
        }

        return $tokens;
    }

    /**
     * What a token stands for in a shape: identifiers all alike, literals by their text, the rest as it is.
     */
    private static function wordOf(string $raw): string
    {
        $first = $raw[0];

        return match (true) {
            $first === '"' || $first === "'" => 'S'.substr($raw, 1, -1),
            $first === '`' => 'T'.$raw,
            ctype_digit($first) => 'N'.$raw,
            $first === '/' && strlen($raw) > 1 => 'R'.$raw,
            ctype_alpha($first) || $first === '_' || $first === '$' => self::identifierWord($raw),
            default => $raw,
        };
    }

    /**
     * @param  string  $raw
     * @return string
     */
    private static function identifierWord(string $raw): string
    {
        if (in_array($raw, self::KEYWORDS, true)) {
            return $raw;
        }

        return 'I';
    }

    /**
     * @param  list<array{raw: string, word: string, start: int, newline: bool}>  $tokens
     * @return array<int, int> the place of each bracket that opens, with the place of the one that closes it
     */
    private static function pairsOf(array $tokens): array
    {
        $pairs = [];
        $open = [];

        foreach ($tokens as $location => $token) {
            if (in_array($token['raw'], ['(', '[', '{'], true)) {
                $open[] = $location;
            } elseif (in_array($token['raw'], [')', ']', '}'], true) && $open !== []) {
                $pairs[array_pop($open)] = $location;
            }
        }

        return $pairs;
    }

    /**
     * @param  list<array{raw: string, word: string, start: int, newline: bool}>  $tokens
     * @param  int  $location
     * @return bool
     */
    private static function opensBlock(array $tokens, int $location): bool
    {
        if ($tokens[$location]['raw'] !== '{') {
            return false;
        }

        $before = $tokens[$location - 1]['raw'] ?? null;

        return $before === null || in_array($before, self::BLOCK_AFTER, true);
    }

    /**
     * @param  list<array{raw: string, word: string, start: int, newline: bool}>  $tokens
     * @param  array<int, int>  $pairs
     * @param  int  $from
     * @param  int  $to
     * @return array{start: int, shape: string}|null
     */
    private static function shapeOf(array $tokens, array $pairs, int $from, int $to): array|null
    {
        $statements = array_filter(
            self::statementsIn($tokens, $pairs, $from, $to),
            fn (array $statement) => self::isExecutable($tokens, $statement),
        );

        if (count($statements) < self::MIN_STATEMENTS) {
            return null;
        }

        $words = [];

        foreach ($statements as [$begin, $end]) {
            $words = [
                ...$words,
                ...array_column(array_slice($tokens, $begin, $end - $begin), 'word'),
                '|',
            ];
        }

        if (count($words) < self::MIN_TOKENS) {
            return null;
        }

        $first = array_values($statements)[0];

        return [
            'start' => $tokens[$first[0]]['start'],
            'shape' => md5(implode("\x1f", $words)),
        ];
    }

    /**
     * @param  list<array{raw: string, word: string, start: int, newline: bool}>  $tokens
     * @param  array<int, int>  $pairs
     * @param  int  $from
     * @param  int  $to
     * @return list<array{int, int}> where each statement of the range begins and ends
     */
    private static function statementsIn(array $tokens, array $pairs, int $from, int $to): array
    {
        $statements = [];
        $start = $from;
        $location = $from;

        while ($location < $to) {
            $closesBlock = false;

            if (isset($pairs[$location]) && $pairs[$location] < $to) {
                $closesBlock = self::opensBlock($tokens, $location);
                $location = $pairs[$location] + 1;
            } else {
                $location++;
            }

            if ($location >= $to) {
                break;
            }

            if (self::endsAt($tokens, $location, $closesBlock)) {
                $statements[] = [
                    $start,
                    $location,
                ];

                $start = $location;
            }
        }

        if ($start < $to) {
            $statements[] = [
                $start,
                $to,
            ];
        }

        return $statements;
    }

    /**
     * Whether a statement ends before the token at the place: after a semicolon, after a block that nothing goes on
     * from, or at a new line that does not go on from the line before.
     *
     * @param  list<array{raw: string, word: string, start: int, newline: bool}>  $tokens
     * @param  int  $location
     * @param  bool  $closesBlock
     * @return bool
     */
    private static function endsAt(array $tokens, int $location, bool $closesBlock): bool
    {
        $last = $tokens[$location - 1]['raw'];
        $next = $tokens[$location];
        $goesOn = in_array($next['raw'], self::STARTS_AGAIN, true);

        if ($last === ';') {
            return true;
        }

        if ($closesBlock) {
            return ! $goesOn;
        }

        return $next['newline'] && ! $goesOn && ! in_array($last, self::UNFINISHED_AFTER, true);
    }

    /**
     * @param  list<array{raw: string, word: string, start: int, newline: bool}>  $tokens
     * @param  array{int, int}  $statement
     * @return bool
     */
    private static function isExecutable(array $tokens, array $statement): bool
    {
        $raws = array_column(array_slice($tokens, $statement[0], 3), 'raw');

        if (($raws[0] ?? ';') === 'export') {
            if (in_array($raws[1] ?? '', ['{', '*'], true)) {
                return false;
            }

            $raws = array_slice($raws, 1);
        }

        $first = $raws[0] ?? ';';
        $declaresType = $first === 'type' && in_array($raws[2] ?? '', ['=', '<'], true);

        return ! in_array($first, ['import', 'interface', ';'], true) && ! $declaresType;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('matching statement shapes are found after identifiers change', ['tests/Fixtures/SharedScriptLogic'], [[
                        'tests/Fixtures/SharedScriptLogic'.'/FirstPanel.vue:3',
                        'tests/Fixtures/SharedScriptLogic'.'/SecondPanel.vue:3',
                    ]]),
                ];
            }
        };
    }
}
