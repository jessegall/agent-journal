<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Values the browser code makes up that the server owns. A fact is "line, tab, fault": an empty literal after `??`
 * on server or dataset input, an object literal typed as a generated server type, or a cast that gives server data a
 * type parameter or goes through unknown. Values read from `props` or `dataset` are server input.
 *
 * @extends CodeValidator<string>
 */
final readonly class FrontendInventedValueValidator extends CodeValidator
{
    /**
     * The shell.
     */
    private const string SHELL = 'resources/js';

    /**
     * The left out.
     */
    private const array LEFT_OUT = [
        'generated',
        'routes',
        'actions',
        'wayfinder',
        'testing',
    ];

    /**
     * The left out names.
     */
    private const array LEFT_OUT_NAMES = [
        '.test.ts',
        '.spec.ts',
        '.d.ts',
        'Testing.ts',
    ];

    /**
     * The empty literal.
     */
    private const string EMPTY_LITERAL = 'an empty literal invents a value for server or dataset input';

    /**
     * The generated literal.
     */
    private const string GENERATED_LITERAL = 'an object literal invents a generated server value';

    /**
     * The cast.
     */
    private const string CAST = 'a cast invents the type of server data';

    /**
     * The script block.
     */
    private const string SCRIPT_BLOCK = '~<script\b[^>]*>(.*?)</script>~s';

    /**
     * The masked.
     */
    private const string MASKED = '~("(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`)'
        .'|//[^\n]*|/\*.*?\*/~s';

    /**
     * The chain.
     */
    private const string CHAIN = '[A-Za-z_$][\w$]*(?:\??\.[A-Za-z_$][\w$]*|\[[^\[\]]*\])*';

    /**
     * The type list.
     */
    private const string TYPE_LIST = '(?:\s+as\s+[A-Za-z_$][\w$.]*(?:<[^<>]*>)?(?:\[\])*)*';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'frontend-invented-values:1';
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

        $faults = [];

        foreach (self::scriptsOf($file) as [$script, $base]) {
            foreach (self::faultsIn($script) as [$offset, $fault]) {
                $faults[] = [
                    $base + $offset,
                    $fault,
                ];
            }
        }

        usort($faults, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_map(fn (array $fault) => self::lineOf($file->code, $fault[0])."\t".$fault[1], $faults);
    }

    /**
     * @param  string  $code
     * @param  int  $offset
     * @return int
     */
    private static function lineOf(string $code, int $offset): int
    {
        return 1 + substr_count($code, "\n", 0, $offset);
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string> each finding as "file:line, tab, fault"
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach ($facts as $path => $faults) {
            foreach ($faults as $fault) {
                $findings[] = self::relative($path).':'.$fault;
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Read server data through its generated type and leave out the literal that stands in for it.';
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isLeftOut(string $path): bool
    {
        $normal = str_replace('\\', '/', $path);

        foreach (self::LEFT_OUT_NAMES as $name) {
            if (str_ends_with($normal, $name)) {
                return true;
            }
        }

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
     * The code with each comment blanked and the inside of each string blanked; every length stays.
     */
    private static function bare(string $script): string
    {
        return self::regexReplaceCallback(self::MASKED, self::maskOf(...), $script);
    }

    /**
     * @param  array<array-key, string>  $found
     * @return string
     */
    private static function maskOf(array $found): string
    {
        if (($found[1] ?? '') === '') {
            return self::regexReplace('~[^\n]~', ' ', $found[0]);
        }

        $quote = $found[0][0];
        $inside = substr($found[0], 1, -1);

        return $quote.self::regexReplace('~[^\n]~', ' ', $inside).$quote;
    }

    /**
     * @param  string  $script
     * @return list<array{int, string}> the place and the fault of each finding of one script
     */
    private static function faultsIn(string $script): array
    {
        $bare = self::bare($script);
        $generated = self::generatedNames($script);
        $parameters = self::typeParameters($bare);
        $declared = self::serverNames($bare);

        return [
            ...self::emptyLiterals($bare, $declared),
            ...self::generatedLiterals($bare, $generated),
            ...self::casts($bare, $declared, $parameters),
        ];
    }

    /**
     * @param  string  $script
     * @return list<string> the names imported from the generated types
     */
    private static function generatedNames(string $script): array
    {
        $clean = self::regexReplaceCallback(self::MASKED, self::commentBlank(...), $script);
        $pattern = '~import\s+(?:type\s+)?(?:[\w$]+\s*,\s*)?\{([^}]*)\}\s*from\s*[\'"]([^\'"]+)[\'"]~';

        self::regexMatchAll($pattern, $clean, $imports, PREG_SET_ORDER);

        $names = [];

        foreach ($imports as $import) {
            if (! str_contains($import[2], 'generated/types/') && ! str_ends_with($import[2], '/CoreTypes')) {
                continue;
            }

            foreach (explode(',', $import[1]) as $specifier) {
                if (self::regexMatch('~^\s*(?:type\s+)?([\w$]+)(?:\s+as\s+([\w$]+))?\s*$~', $specifier, $found) === 1) {
                    $names[] = $found[2] ?? $found[1];
                }
            }
        }

        return $names;
    }

    /**
     * @param  array<array-key, string>  $found
     * @return string
     */
    private static function commentBlank(array $found): string
    {
        $isString = ($found[1] ?? '') !== '';

        if ($isString) {
            return $found[0];
        }

        return self::regexReplace('~[^\n]~', ' ', $found[0]);
    }

    /**
     * @param  string  $bare
     * @return list<string> the type parameters of the generic functions of the script
     */
    private static function typeParameters(string $bare): array
    {
        $headers = [
            '~function\s*\*?\s*[\w$]*\s*<([^()]*?)>\s*\(~',
            '~=\s*(?:async\s*)?<([^()=]*?)>\s*\(~',
        ];

        $names = [];

        foreach ($headers as $header) {
            self::regexMatchAll($header, $bare, $found);

            foreach ($found[1] as $parameters) {
                self::regexMatchAll('~(?:^|,)\s*([A-Za-z_$][\w$]*)~', $parameters, $listed);

                foreach ($listed[1] as $name) {
                    $names[] = (string) $name;
                }
            }
        }

        return $names;
    }

    /**
     * The names that hold server input, each with the place its declaration begins.
     *
     * @param  string  $bare
     * @return array<string, int>
     */
    private static function serverNames(string $bare): array
    {
        $pattern = '~(?<![\w$.])(?:const|let|var)\s+(\{[^;]*?\}|\[[^;]*?\]|[\w$]+)\s*(?::\s*[^=;]+?)?=(?![=>])\s*~';

        self::regexMatchAll($pattern, $bare, $found, PREG_OFFSET_CAPTURE);

        $known = [];

        foreach ($found[0] as $index => [$text, $offset]) {
            $initial = substr($bare, $offset + strlen($text), 300);

            $isServer = self::regexMatch(self::initialPattern(), $initial, $segments) === 1
                && self::isFromServer($segments[1], $known, $offset);

            if ($isServer) {
                foreach (self::namesBound($found[1][$index][0]) as $name) {
                    $known[$name] ??= $offset;
                }
            }
        }

        return $known;
    }

    /**
     * @return string
     */
    private static function initialPattern(): string
    {
        $ends = '(?:[;,)\]}]|\r?\n\s*(?![.?+\-*/%<>=&|(\[:])|$)';

        return '~^\(?\s*('.self::CHAIN.')'.self::TYPE_LIST.'\s*\)?[ \t]*'.$ends.'~';
    }

    /**
     * Whether the chain starts from a known server name, or goes through a property named props or dataset.
     *
     * @param  string  $chain
     * @param  array<string, int>  $known
     * @param  int  $at
     * @return bool
     */
    private static function isFromServer(string $chain, array $known, int $at): bool
    {
        $plain = self::regexReplace('~\[[^\[\]]*\]~', '', $chain);

        self::regexMatch('~^[\w$]+~', $plain, $root);
        self::regexMatchAll('~\??\.([\w$]+)~', $plain, $properties);

        return ($known[$root[0]] ?? PHP_INT_MAX) <= $at
            || array_intersect($properties[1], ['props', 'dataset']) !== [];
    }

    /**
     * @param  string  $binding
     * @return list<string> the names a binding gives, whether one name or a pattern
     */
    private static function namesBound(string $binding): array
    {
        $binding = trim($binding);

        if ($binding === '' || ! in_array($binding[0], ['{', '['], true)) {
            if ($binding === '') {
                return [];
            }

            return [
                $binding,
            ];
        }

        $names = [];

        foreach (self::segmentsOf(substr($binding, 1, -1)) as $segment) {
            $segment = trim(self::regexReplace('~^\.\.\.~', '', trim($segment)));
            $bound = self::regexReplace('~\s*=(?![=>]).*$~s', '', $segment);
            $bound = self::regexMatch('~^[^:]+:\s*(.+)$~s', $bound, $renamed) === 1 ? $renamed[1] : $bound;

            $names = [
                ...$names,
                ...self::namesBound($bound),
            ];
        }

        return $names;
    }

    /**
     * The text split at the commas that stand outside every bracket.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function segmentsOf(string $text): array
    {
        $segments = [];
        $depth = 0;
        $start = 0;

        for ($location = 0; $location < strlen($text); $location++) {
            $depth += match ($text[$location]) {
                '(', '[', '{' => 1,
                ')', ']', '}' => -1,
                default => 0,
            };

            if ($text[$location] === ',' && $depth === 0) {
                $segments[] = substr($text, $start, $location - $start);

                $start = $location + 1;
            }
        }

        $segments[] = substr($text, $start);

        return array_values(array_filter($segments, fn (string $segment) => trim($segment) !== ''));
    }

    /**
     * @param  string  $bare
     * @param  array<string, int>  $known
     * @return list<array{int, string}>
     */
    private static function emptyLiterals(string $bare, array $known): array
    {
        $right = '(\'\'|""|``|0(?![\w.])|\{\s*\}|\[\s*\])';
        $after = '(?=[ \t]*(?:[;,)\]}:?]|as\b|satisfies\b|&&|\|\||\?\?|\r?\n|$))';
        $left = '(?<![\w$.])(?:\(\s*)?('.self::CHAIN.')'.self::TYPE_LIST.'\s*\)?';

        self::regexMatchAll('~'.$left.'\s*\?\?(?!=)\s*'.$right.$after.'~', $bare, $found, PREG_OFFSET_CAPTURE);

        $faults = [];

        foreach ($found[0] as $index => [, $offset]) {
            $isLeft = ! self::continuesLeft($bare, $offset)
                && self::isFromServer($found[1][$index][0], $known, $offset);

            if ($isLeft) {
                $faults[] = [
                    $offset,
                    self::EMPTY_LITERAL,
                ];
            }
        }

        return $faults;
    }

    /**
     * Whether an operator stands before the place, so the expression there is only the end of a longer one.
     */
    private static function continuesLeft(string $text, int $location): bool
    {
        $before = substr($text, max(0, $location - 40), min(40, $location));

        return self::regexMatch('~[-+*/%^<>\~!&|.](?<!=>)\s*$~', $before) === 1;
    }

    /**
     * @param  string  $bare
     * @param  list<string>  $generated
     * @return list<array{int, string}>
     */
    private static function generatedLiterals(string $bare, array $generated): array
    {
        $faults = [];

        $declaration = '~(?<![\w$.])(?:const|let|var)\s+([\w$]+)\s*:\s*([A-Za-z_$][\w$]*)(?:<[^<>]*>)?((?:\[\])*)'
            .'\s*=(?![=>])\s*~';

        self::regexMatchAll($declaration, $bare, $declared, PREG_OFFSET_CAPTURE);

        foreach ($declared[0] as $index => [$text, $offset]) {
            $literal = self::literalAt($bare, $offset + strlen($text));

            $isGenerated = in_array($declared[2][$index][0], $generated, true)
                && $literal !== null
                && self::buildsGenerated($literal, intdiv(strlen($declared[3][$index][0]), 2));

            if ($isGenerated) {
                $faults[] = [
                    $declared[1][$index][1],
                    self::GENERATED_LITERAL,
                ];
            }
        }

        $cast = '~(?<![\w$.])(?:as|satisfies)\s+([A-Za-z_$][\w$]*)(?:<[^<>]*>)?((?:\[\])*)~';

        self::regexMatchAll($cast, $bare, $casts, PREG_OFFSET_CAPTURE);

        foreach ($casts[0] as $index => [, $offset]) {
            $start = self::literalStartBefore($bare, $offset);

            $isGenerated = in_array($casts[1][$index][0], $generated, true)
                && $start !== null
                && self::buildsGenerated(
                    substr($bare, $start, self::closerOf($bare, $start) - $start + 1),
                    intdiv(strlen($casts[2][$index][0]), 2),
                );

            if ($isGenerated) {
                $faults[] = [
                    $start,
                    self::GENERATED_LITERAL,
                ];
            }
        }

        return $faults;
    }

    /**
     * @param  string  $bare
     * @param  array<string, int>  $known
     * @param  list<string>  $parameters
     * @return list<array{int, string}>
     */
    private static function casts(string $bare, array $known, array $parameters): array
    {
        self::regexMatchAll('~(?<![\w$.])as\s+([A-Za-z_$][\w$]*)~', $bare, $casts, PREG_OFFSET_CAPTURE);

        $left = '~(?<![\w$.\]])('.self::CHAIN.')('.self::TYPE_LIST.')\s+$~';
        $faults = [];

        foreach ($casts[0] as $index => [, $offset]) {
            $from = max(0, $offset - 300);
            $before = substr($bare, $from, $offset - $from);

            if (self::regexMatch($left, $before, $expression, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            $location = $from + $expression[1][1];
            $isUnknown = self::regexMatch('~\sas\s+unknown(?:\[\])*$~', $expression[2][0]) === 1;

            $isCast = ! self::continuesLeft($bare, $location)
                && self::isFromServer($expression[1][0], $known, $location)
                && (in_array($casts[1][$index][0], $parameters, true) || $isUnknown);

            if ($isCast) {
                $faults[] = [
                    $location,
                    self::CAST,
                ];
            }
        }

        return $faults;
    }

    /**
     * The object or array literal that starts at the place, when one does.
     */
    private static function literalAt(string $text, int $location): string|null
    {
        if (! in_array($text[$location] ?? '', ['{', '['], true)) {
            return null;
        }

        return substr($text, $location, self::closerOf($text, $location) - $location + 1);
    }

    /**
     * Where the literal that ends right before the place begins, when one does.
     */
    private static function literalStartBefore(string $text, int $location): int|null
    {
        $end = strlen(rtrim(substr($text, 0, $location))) - 1;

        if ($end < 0 || ! in_array($text[$end], ['}', ']'], true)) {
            return null;
        }

        $depth = 0;

        for ($at = $end; $at >= 0; $at--) {
            $depth += match ($text[$at]) {
                ')', ']', '}' => 1,
                '(', '[', '{' => -1,
                default => 0,
            };

            if ($depth === 0) {
                if (in_array($text[$at], ['{', '['], true)) {
                    return $at;
                }

                return null;
            }
        }

        return null;
    }

    /**
     * @param  string  $text
     * @param  int  $open
     * @return int
     */
    private static function closerOf(string $text, int $open): int
    {
        $depth = 0;
        $length = strlen($text);

        for ($location = $open; $location < $length; $location++) {
            $depth += match ($text[$location]) {
                '(', '[', '{' => 1,
                ')', ']', '}' => -1,
                default => 0,
            };

            if ($depth === 0) {
                return $location;
            }
        }

        return $length - 1;
    }

    /**
     * Whether the literal is an object, or an array that holds one at the depth of the type's array brackets.
     */
    private static function buildsGenerated(string $literal, int $arrays): bool
    {
        $literal = trim($literal);

        if ($arrays === 0) {
            return str_starts_with($literal, '{');
        }

        if (! str_starts_with($literal, '[')) {
            return false;
        }

        return array_any(
            self::segmentsOf(substr($literal, 1, -1)),
            fn (string $segment) => self::buildsGenerated($segment, $arrays - 1),
        );
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_empty_literals_constructed_values_and_casts_are_reported(): void
            {
                $fixture = 'tests/Fixtures/FrontendInventedValues/Facts.ts';
                $facts = CodeValidatorRegistry::findingsByFile(FrontendInventedValueValidator::class, [base_path($fixture)]);
                $findings = str_replace(base_path().'/', '', self::faultLines($facts));

                $expected = array_map(fn (int $line) => "{$fixture}:{$line}", range(4, 10));
                $actual = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

                $this->assertSame(
                    $expected,
                    $actual,
                );
            }
        };
    }
}
