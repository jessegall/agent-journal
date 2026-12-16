<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The names the frontend's TypeScript and Vue files declare: an exported name stands alone, a name only its own file
 * sees is written File::name, and a component is named by its file. NamesFollowTheRulesTest judges them with every
 * other name of the project.
 *
 * @extends CodeValidator<DeclaredName>
 */
final readonly class FrontendNamesValidator extends CodeValidator
{
    /**
     * The skipped folders.
     */
    private const array SKIPPED_FOLDERS = [
        'node_modules',
        'vendor',
        'generated',
        'actions',
        'routes',
        'wayfinder',
        'testdata',
    ];

    /**
     * The not method words.
     */
    private const array NOT_METHOD_WORDS = [
        'if',
        'for',
        'while',
        'switch',
        'catch',
        'with',
        'return',
        'typeof',
        'await',
        'new',
        'in',
        'of',
        'else',
        'do',
        'yield',
        'throw',
        'void',
        'delete',
        'case',
        'super',
        'function',
    ];

    /**
     * The script block.
     */
    private const string SCRIPT_BLOCK = '/<script\b[^>]*>([\s\S]*?)<\/script>/';

    /**
     * The declaration.
     */
    private const string DECLARATION = '/(?<![\w$.])((?:(?:export|default|declare|async|abstract)\s+)*)'
        .'(?:(function)\s*\*?\s*([\w$]+)|(class)\s+([\w$]+)|(interface)\s+([\w$]+)|(type)\s+([\w$]+)\s*[=<]'
        .'|(?:const\s+)?(enum)\s+([\w$]+)|(const|let|var)(?=[\s{\[]))/';

    /**
     * The variable keyword.
     */
    private const string VARIABLE_KEYWORD = '/(?<![\w$.])(?:const|let|var)(?![\w$])(?!\s+enum\b)/';

    /**
     * The single arrow.
     */
    private const string SINGLE_ARROW = '/(?<![\w$.])([A-Za-z_$][\w$]*)\s*=>/';

    /**
     * The catch variable.
     */
    private const string CATCH_VARIABLE = '/(?<![\w$.])catch\s*\(\s*([\w$]+)/';

    /**
     * The function header.
     */
    private const string FUNCTION_HEADER = '/(?<![\w$.])function\s*\*?\s*[\w$]*\s*(?:<[^()]*>)?\s*$/';

    /**
     * The parameter prefix.
     */
    private const string PARAMETER_PREFIX = '/^(?:@[\w$.]+(?:\([^)]*\))?\s*|(?:public|private|protected|readonly|override)\s+)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'frontend-names:1';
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
            ...self::domainFolders('resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            __DIR__.'/../Support/DeclaredName.php',
            __DIR__.'/../Support/NameWordSplitter.php',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Rename each name at its source: php tools/refactor rename --map=<word>:<new word>,...';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, dirname(__DIR__, 4));

        if (! self::isNameSource($path)) {
            return [];
        }

        $name = pathinfo($path, PATHINFO_FILENAME);

        if (! str_ends_with($path, '.vue')) {
            return self::namesIn($name, $path, $file->code, 0);
        }

        $names = [new DeclaredName('component', $name, "{$path}:1")];

        self::regexMatchAll(self::SCRIPT_BLOCK, $file->code, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($blocks as $block) {
            $offset = substr_count($file->code, "\n", 0, $block[0][1]);

            array_push($names, ...self::namesIn($name, $path, $block[1][0], $offset));
        }

        return $names;
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isNameSource(string $path): bool
    {
        if (str_ends_with($path, '.test.ts') || str_ends_with($path, '.d.ts')) {
            return false;
        }

        return array_intersect(explode('/', dirname($path)), self::SKIPPED_FOLDERS) === [];
    }

    /**
     * The names one script declares: its top-level declarations in order, then the names inside its functions.
     *
     * @param  string  $module
     * @param  string  $path
     * @param  string  $script
     * @param  int  $lineOffset
     * @return list<DeclaredName>
     */
    private static function namesIn(string $module, string $path, string $script, int $lineOffset): array
    {
        $clean = self::blanked($script);
        [$matches, $depths] = self::structure($clean);
        $found = [];
        $regions = [];
        $inner = [];

        self::regexMatchAll(self::DECLARATION, $clean, $declarations, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($declarations as $declaration) {
            self::addTopLevel($declaration, $clean, $matches, $depths, $found);
        }

        foreach ($matches as $open => $close) {
            if ($clean[$open] === '(') {
                self::addParameterList($clean, $matches, $open, $close, $inner, $regions);
            }
        }

        self::addSingleArrows($clean, $matches, $inner, $regions);

        foreach ($declarations as $declaration) {
            self::addInnerFunction($declaration, $clean, $depths, $regions, $inner);
        }

        self::addInnerVariables($clean, $matches, $regions, $inner);

        $ordered = self::byOffset($inner);

        $names = [];

        foreach ($found as [$offset, $type, $name, $isExported]) {
            $names[] = self::declared($type, $name, $isExported, $module, $path, $clean, $offset, $lineOffset);
        }

        foreach ($ordered as [$offset, $type, $name]) {
            $names[] = self::declared($type, $name, false, $module, $path, $clean, $offset, $lineOffset);
        }

        return $names;
    }

    /**
     * @param  string  $type
     * @param  string  $name
     * @param  bool  $isExported
     * @param  string  $module
     * @param  string  $path
     * @param  string  $clean
     * @param  int  $offset
     * @param  int  $lineOffset
     * @return DeclaredName
     */
    private static function declared(
        string $type,
        string $name,
        bool $isExported,
        string $module,
        string $path,
        string $clean,
        int $offset,
        int $lineOffset,
    ): DeclaredName {
        $line = substr_count($clean, "\n", 0, $offset) + 1 + $lineOffset;
        $written = $isExported ? $name : "{$module}::{$name}";

        return new DeclaredName($type, $written, "{$path}:{$line}");
    }

    /**
     * @param  list<array{int, string, string}>  $inner
     * @return list<array{int, string, string}>
     */
    private static function byOffset(array $inner): array
    {
        usort($inner, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return $inner;
    }

    /**
     * @param  array<int, array{string, int}>  $declaration
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  array<int, int>  $depths
     * @param  list<array{int, string, string, bool}>  $found
     */
    private static function addTopLevel(
        array $declaration,
        string $clean,
        array $matches,
        array $depths,
        array &$found,
    ): void {
        $start = $declaration[0][1];

        if (($depths[$start] ?? 0) !== 0 || ! self::startsStatement($clean, $start)) {
            return;
        }

        $isExported = self::regexMatch('/\bexport\b/', $declaration[1][0]) === 1;

        if (isset($declaration[12]) && $declaration[12][0] !== '') {
            $from = $declaration[12][1] + strlen($declaration[12][0]);

            foreach (self::declarators($clean, $matches, $from) as [$at, $names]) {
                foreach ($names as $name) {
                    $found[] = [
                        $at,
                        'variable',
                        $name,
                        $isExported,
                    ];
                }
            }

            return;
        }

        $typed = [
            2 => [
                'function',
                3,
            ],
            4 => [
                'class',
                5,
            ],
            6 => [
                'type',
                7,
            ],
            8 => [
                'type',
                9,
            ],
            10 => [
                'enum',
                11,
            ],
        ];

        foreach ($typed as $group => [$type, $nameGroup]) {
            if (isset($declaration[$group]) && $declaration[$group][0] !== '') {
                $found[] = [
                    $start,
                    $type,
                    $declaration[$nameGroup][0],
                    $isExported,
                ];
            }
        }
    }

    /**
     * @param  array<int, array{string, int}>  $declaration
     * @param  string  $clean
     * @param  array<int, int>  $depths
     * @param  list<array{int, int}>  $regions
     * @param  list<array{int, string, string}>  $inner
     */
    private static function addInnerFunction(
        array $declaration,
        string $clean,
        array $depths,
        array $regions,
        array &$inner,
    ): void {
        $start = $declaration[0][1];
        $isFunction = isset($declaration[2]) && $declaration[2][0] !== '';

        if (! $isFunction || ($depths[$start] ?? 0) === 0 || ! self::startsStatement($clean, $start)) {
            return;
        }

        if (self::isInside($regions, $start)) {
            $inner[] = [
                $start,
                'function',
                $declaration[3][0],
            ];
        }
    }

    /**
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  list<array{int, int}>  $regions
     * @param  list<array{int, string, string}>  $inner
     */
    private static function addInnerVariables(string $clean, array $matches, array $regions, array &$inner): void
    {
        self::regexMatchAll(self::VARIABLE_KEYWORD, $clean, $keywords, PREG_OFFSET_CAPTURE);

        foreach ($keywords[0] as [$keyword, $at]) {
            if (! self::isInside($regions, $at)) {
                continue;
            }

            foreach (self::declarators($clean, $matches, $at + strlen($keyword)) as [$start, $names]) {
                foreach ($names as $name) {
                    $inner[] = [
                        $start,
                        'variable',
                        $name,
                    ];
                }
            }
        }

        self::regexMatchAll(self::CATCH_VARIABLE, $clean, $catches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($catches as $catch) {
            if (self::isInside($regions, $catch[0][1])) {
                $inner[] = [
                    (int) $catch[1][1],
                    'variable',
                    (string) $catch[1][0],
                ];
            }
        }
    }

    /**
     * A parenthesised group that is a parameter list: after a function keyword, before an arrow, or before a method
     * body. Its parameters are named and its body is a region where inner names are read.
     *
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  int  $open
     * @param  int  $close
     * @param  list<array{int, string, string}>  $inner
     * @param  list<array{int, int}>  $regions
     */
    private static function addParameterList(
        string $clean,
        array $matches,
        int $open,
        int $close,
        array &$inner,
        array &$regions,
    ): void {
        $header = self::headerAfter($clean, $close, $matches);
        $before = substr($clean, max(0, $open - 160), min(160, $open));
        $isFunction = self::regexMatch(self::FUNCTION_HEADER, $before) === 1;

        $isParameterList = $isFunction
            || $header['kind'] === 'arrow'
            || ($header['kind'] === 'body' && self::isMethodHeader($before))
            || ($header['kind'] === 'signature' && self::isMethodHeader($before)
                && self::isMemberPosition($clean, $open));

        if (! $isParameterList) {
            return;
        }

        foreach (self::parametersIn($clean, $open, $close) as [$at, $name]) {
            $inner[] = [
                $at,
                'parameter',
                $name,
            ];
        }

        if ($header['body'] !== null) {
            $regions[] = [
                $header['body'],
                $matches[$header['body']] ?? strlen($clean),
            ];
        }
    }

    /**
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  list<array{int, string, string}>  $inner
     * @param  list<array{int, int}>  $regions
     */
    private static function addSingleArrows(string $clean, array $matches, array &$inner, array &$regions): void
    {
        self::regexMatchAll(self::SINGLE_ARROW, $clean, $arrows, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($arrows as $arrow) {
            $at = (int) $arrow[1][1];

            if (self::followsReturnColon($clean, $at) || self::followsTypeOperator($clean, $at)) {
                continue;
            }

            $inner[] = [
                $at,
                'parameter',
                (string) $arrow[1][0],
            ];

            $after = self::skipSpace($clean, $arrow[0][1] + strlen($arrow[0][0]));

            if (($clean[$after] ?? '') === '{') {
                $regions[] = [
                    $after,
                    $matches[$after] ?? strlen($clean),
                ];
            }
        }
    }

    /**
     * Whether the name ends a type (after a union, an intersection or a type guard) rather than being a parameter.
     */
    private static function followsTypeOperator(string $clean, int $at): bool
    {
        $before = self::skipSpaceBackwards($clean, $at - 1);

        if ($before >= 1 && ($clean[$before] === '|' || $clean[$before] === '&')) {
            return true;
        }

        return self::regexMatch('/(?<![\w$.])is$/', substr($clean, max(0, $before - 2), min(3, $before + 1))) === 1;
    }

    /**
     * @param  string  $clean
     * @param  int  $at
     * @return bool
     */
    private static function followsReturnColon(string $clean, int $at): bool
    {
        $colon = self::skipSpaceBackwards($clean, $at - 1);

        if ($colon < 0 || $clean[$colon] !== ':') {
            return false;
        }

        $before = self::skipSpaceBackwards($clean, $colon - 1);

        return $before >= 0 && $clean[$before] === ')';
    }

    /**
     * @param  string  $before
     * @return bool
     */
    private static function isMethodHeader(string $before): bool
    {
        $trimmed = rtrim($before);

        if ($trimmed === '') {
            return false;
        }

        if (self::regexMatch('/([\w$]+)$/', $trimmed, $word) === 1) {
            return ! in_array($word[1], self::NOT_METHOD_WORDS, true)
                || self::regexMatch('/(?:static|public|private|protected|async|get|set|readonly)\s+[\w$]+$/', $trimmed) === 1;
        }

        return in_array($trimmed[-1], [']', '>'], true);
    }

    /**
     * What follows a parameter list: an arrow, or a body, with the offset of the body's opening brace.
     *
     * @param  string  $clean
     * @param  int  $close
     * @param  array<int, int>  $matches
     * @return array{kind: string, body: int|null}
     */
    private static function headerAfter(string $clean, int $close, array $matches): array
    {
        $length = strlen($clean);
        $i = self::skipSpace($clean, $close + 1);

        $none = [
            'kind' => 'none',
            'body' => null,
        ];

        if (substr($clean, $i, 2) === '=>') {
            return [
                'kind' => 'arrow',
                'body' => self::bodyAfter($clean, $i + 2),
            ];
        }

        if (($clean[$i] ?? '') === '{') {
            return [
                'kind' => 'body',
                'body' => $i,
            ];
        }

        if (($clean[$i] ?? '') !== ':') {
            return $none;
        }

        $angle = 0;

        $isFunctionType = false;

        for ($j = $i + 1; $j < $length; $j++) {
            $c = $clean[$j];

            if ($c === '=' && ($clean[$j + 1] ?? '') === '>' && $isFunctionType) {
                $j++;

                continue;
            }

            if ($c === '=' && ($clean[$j + 1] ?? '') === '>') {
                if ($angle === 0) {
                    return [
                        'kind' => 'arrow',
                        'body' => self::bodyAfter($clean, $j + 2),
                    ];
                }

                return $none;
            }

            if ($c === '(' || $c === '[') {
                $isFunctionType = $isFunctionType || ($c === '(' && self::skipSpace($clean, $i + 1) === $j);
                $j = $matches[$j] ?? $length;

                continue;
            }

            if ($c === '<') {
                $angle++;
            } elseif ($c === '>' && $angle > 0) {
                $angle--;
            } elseif ($c === '{' && $angle === 0 && ! self::isTypeLiteral($clean, $matches, $j)) {
                return [
                    'kind' => 'body',
                    'body' => $j,
                ];
            } elseif ($c === '{') {
                $j = $matches[$j] ?? $length;
            } elseif (in_array($c, [';', ',', '}'], true) && $angle === 0) {
                return [
                    'kind' => 'signature',
                    'body' => null,
                ];
            } elseif ($c === "\n" && $angle === 0 && ! self::continuesLine($clean, $j)) {
                return [
                    'kind' => 'signature',
                    'body' => null,
                ];
            } elseif (in_array($c, ['=', ')', ']'], true) && $angle === 0) {
                return $none;
            }
        }

        return $none;
    }

    /**
     * Whether the brace in a return type opens an object type, which a body, an arrow or an operator follows.
     *
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  int  $open
     * @return bool
     */
    private static function isTypeLiteral(string $clean, array $matches, int $open): bool
    {
        $after = self::skipSpace($clean, ($matches[$open] ?? strlen($clean)) + 1);
        $next = $clean[$after] ?? '';

        return $next === '{' || $next === '&' || $next === '|' || $next === '[' || substr($clean, $after, 2) === '=>';
    }

    /**
     * Whether the name before the offset stands where a member of a type begins.
     */
    private static function isMemberPosition(string $clean, int $open): bool
    {
        $name = self::skipSpaceBackwards($clean, $open - 1);

        while ($name >= 0 && (ctype_alnum($clean[$name]) || $clean[$name] === '_' || $clean[$name] === '$')) {
            $name--;
        }

        $previous = self::skipSpaceBackwards($clean, $name);

        return $previous < 0 || $clean[$previous] === ',' || self::startsStatement($clean, $name + 1);
    }

    /**
     * @param  string  $clean
     * @param  int  $from
     * @return int|null
     */
    private static function bodyAfter(string $clean, int $from): int|null
    {
        $i = self::skipSpace($clean, $from);

        if (($clean[$i] ?? '') === '{') {
            return $i;
        }

        return null;
    }

    /**
     * @param  string  $clean
     * @param  int  $open
     * @param  int  $close
     * @return list<array{int, string}> the offset of each parameter and each name it binds
     */
    private static function parametersIn(string $clean, int $open, int $close): array
    {
        $content = substr($clean, $open + 1, $close - $open - 1);
        $found = [];

        foreach (self::splitTop($content, $open + 1, true) as [$segment, $at]) {
            $rest = ltrim($segment);

            if ($rest === '') {
                continue;
            }

            $start = $at + strlen($segment) - strlen($rest);

            while (self::regexMatch(self::PARAMETER_PREFIX, $rest, $prefix) === 1) {
                $rest = substr($rest, strlen($prefix[0]));
            }

            if (str_starts_with($rest, '...')) {
                $rest = ltrim(substr($rest, 3));
            }

            foreach (self::boundNames($rest) as $name) {
                $found[] = [
                    $start,
                    $name,
                ];
            }
        }

        return $found;
    }

    /**
     * The names a binding at the start of the text declares: one identifier, or those of a destructuring pattern.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function boundNames(string $text): array
    {
        if ($text === '') {
            return [];
        }

        if ($text[0] === '{' || $text[0] === '[') {
            return self::patternNames(self::balancedGroup($text));
        }

        if (self::regexMatch('/^[\w$]+/', $text, $word) === 1) {
            return [
                $word[0],
            ];
        }

        return [];
    }

    /**
     * @param  string  $text
     * @return string
     */
    private static function balancedGroup(string $text): string
    {
        $depth = 0;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            if (in_array($text[$i], ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($text[$i], [')', ']', '}'], true)) {
                $depth--;
            }

            if ($depth === 0) {
                return substr($text, 0, $i + 1);
            }
        }

        return $text;
    }

    /**
     * @param  string  $pattern
     * @return list<string>
     */
    private static function patternNames(string $pattern): array
    {
        $isObject = $pattern[0] === '{';
        $names = [];

        foreach (self::splitTop(substr($pattern, 1, -1), 0, false) as [$element]) {
            $element = trim($element);

            if (str_starts_with($element, '...')) {
                $element = trim(substr($element, 3));
            }

            $assign = self::topLevelPosition($element, '=');
            $head = trim($assign === null ? $element : substr($element, 0, $assign));
            $colon = $isObject ? self::topLevelPosition($head, ':') : null;

            if ($colon !== null) {
                $head = trim(substr($head, $colon + 1));
            }

            array_push($names, ...self::boundNames($head));
        }

        return $names;
    }

    /**
     * The text split at its commas outside any brackets (and, for a parameter list, outside type arguments).
     *
     * @param  string  $text
     * @param  int  $base
     * @param  bool  $angles
     * @return list<array{string, int}> each piece with its offset
     */
    private static function splitTop(string $text, int $base, bool $angles): array
    {
        $pieces = [];
        $depth = 0;
        $angle = 0;
        $from = 0;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $c = $text[$i];

            if (in_array($c, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($c, [')', ']', '}'], true)) {
                $depth--;
            } elseif ($angles && $c === '<') {
                $angle++;
            } elseif ($angles && $c === '>' && $angle > 0 && ($text[$i - 1] ?? '') !== '=') {
                $angle--;
            } elseif ($c === ',' && $depth === 0 && $angle === 0) {
                $pieces[] = [
                    substr($text, $from, $i - $from),
                    $base + $from,
                ];

                $from = $i + 1;
            }
        }

        $pieces[] = [
            substr($text, $from),
            $base + $from,
        ];

        return $pieces;
    }

    /**
     * @param  string  $text
     * @param  string  $char
     * @return int|null
     */
    private static function topLevelPosition(string $text, string $char): int|null
    {
        $depth = 0;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $c = $text[$i];

            if (in_array($c, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($c, [')', ']', '}'], true)) {
                $depth--;
            } elseif ($c === $char && $depth === 0 && ! self::isOperatorSegment($text, $i)) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @param  string  $text
     * @param  int  $i
     * @return bool
     */
    private static function isOperatorSegment(string $text, int $i): bool
    {
        if ($text[$i] !== '=') {
            return false;
        }

        $next = $text[$i + 1] ?? '';
        $previous = $text[$i - 1] ?? '';

        return $next === '>' || $next === '=' || $previous === '=' || $previous === '!';
    }

    /**
     * The declarators of a variable list that starts at the offset: the offset of each and the names it binds.
     *
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  int  $from
     * @return list<array{int, list<string>}>
     */
    private static function declarators(string $clean, array $matches, int $from): array
    {
        $found = [];
        $length = strlen($clean);
        $i = $from;

        while (true) {
            $i = self::skipSpace($clean, $i);

            if ($i >= $length) {
                break;
            }

            $start = $i;

            if ($clean[$i] === '{' || $clean[$i] === '[') {
                if (! isset($matches[$i])) {
                    break;
                }

                $names = self::patternNames(substr($clean, $i, $matches[$i] - $i + 1));
                $i = $matches[$i] + 1;
            } elseif (self::regexMatch('/^[\w$]+/', substr($clean, $i, 120), $word) === 1) {
                $names = [$word[0]];
                $i += strlen($word[0]);
            } else {
                break;
            }

            $found[] = [
                $start,
                $names,
            ];

            $i = self::declaratorEnd($clean, $matches, $i);

            if ($i < 0) {
                break;
            }

            $i++;
        }

        return $found;
    }

    /**
     * The offset of the comma that carries a variable list on to its next declarator, or -1 when the list ends.
     *
     * @param  string  $clean
     * @param  array<int, int>  $matches
     * @param  int  $from
     * @return int
     */
    private static function declaratorEnd(string $clean, array $matches, int $from): int
    {
        $length = strlen($clean);
        $angle = 0;
        $assigned = false;

        for ($i = $from; $i < $length; $i++) {
            $c = $clean[$i];

            if ($c === '(' || $c === '[' || $c === '{') {
                if (! isset($matches[$i])) {
                    return -1;
                }

                $i = $matches[$i];
            } elseif ($c === ')' || $c === ']' || $c === '}' || $c === ';') {
                return -1;
            } elseif ($c === ',' && $angle === 0) {
                return $i;
            } elseif ($c === '=' && ($clean[$i + 1] ?? '') === '>') {
                $i++;
            } elseif ($c === '=' && ! $assigned && $angle === 0) {
                $assigned = true;
            } elseif ($c === '<' && (! $assigned || self::opensTypeArguments($clean, $i))) {
                $angle++;
            } elseif ($c === '>' && $angle > 0) {
                $angle--;
            } elseif ($c === "\n" && $angle === 0 && ! self::continuesLine($clean, $i)) {
                return -1;
            } elseif (! $assigned && self::startsWordOfOrIn($clean, $i)) {
                return -1;
            }
        }

        return -1;
    }

    /**
     * Whether the angle bracket directly follows a name, as the type arguments of a call or a new do.
     */
    private static function opensTypeArguments(string $clean, int $at): bool
    {
        $previous = $clean[$at - 1] ?? ' ';

        return ctype_alnum($previous) || $previous === '_' || $previous === '$';
    }

    /**
     * @param  string  $clean
     * @param  int  $i
     * @return bool
     */
    private static function startsWordOfOrIn(string $clean, int $i): bool
    {
        if (($clean[$i] !== 'o' && $clean[$i] !== 'i') || ! ctype_space($clean[$i - 1] ?? 'x')) {
            return false;
        }

        return self::regexMatch('/^(?:of|in)(?![\w$])/', substr($clean, $i, 3)) === 1;
    }

    /**
     * @param  string  $clean
     * @param  int  $newline
     * @return bool
     */
    private static function continuesLine(string $clean, int $newline): bool
    {
        $previous = self::skipSpaceBackwards($clean, $newline - 1);

        if ($previous >= 0 && str_contains('=,+-*/%&|?:<.(>', $clean[$previous])) {
            return true;
        }

        $next = self::skipSpace($clean, $newline + 1);

        return isset($clean[$next]) && str_contains('.?:+-*/&|,', $clean[$next]);
    }

    /**
     * @param  string  $clean
     * @param  int  $at
     * @return bool
     */
    private static function startsStatement(string $clean, int $at): bool
    {
        $previous = self::skipSpaceBackwards($clean, $at - 1);

        if ($previous < 0 || str_contains(';{}', $clean[$previous])) {
            return true;
        }

        $gap = substr($clean, $previous + 1, $at - $previous - 1);

        return str_contains($gap, "\n") && ! str_contains('=,(:?&|+-*/<>!.', $clean[$previous]);
    }

    /**
     * @param  string  $text
     * @param  int  $from
     * @return int
     */
    private static function skipSpace(string $text, int $from): int
    {
        $length = strlen($text);

        while ($from < $length && ctype_space($text[$from])) {
            $from++;
        }

        return $from;
    }

    /**
     * @param  string  $text
     * @param  int  $from
     * @return int
     */
    private static function skipSpaceBackwards(string $text, int $from): int
    {
        while ($from >= 0 && ctype_space($text[$from])) {
            $from--;
        }

        return $from;
    }

    /**
     * @param  list<array{int, int}>  $regions
     * @param  int  $offset
     * @return bool
     */
    private static function isInside(array $regions, int $offset): bool
    {
        foreach ($regions as [$open, $close]) {
            if ($offset > $open && $offset < $close) {
                return true;
            }
        }

        return false;
    }

    /**
     * Each opening bracket with its closing one, and the bracket depth at every offset.
     *
     * @param  string  $clean
     * @return array{array<int, int>, array<int, int>}
     */
    private static function structure(string $clean): array
    {
        $matches = [];
        $depths = [];
        $stack = [];
        $length = strlen($clean);

        for ($i = 0; $i < $length; $i++) {
            $c = $clean[$i];

            $depths[$i] = count($stack);

            if ($c === '(' || $c === '[' || $c === '{') {
                $stack[] = $i;
            } elseif (($c === ')' || $c === ']' || $c === '}') && $stack !== []) {
                $matches[array_pop($stack)] = $i;
            }
        }

        return [
            $matches,
            $depths,
        ];
    }

    /**
     * The script with comments, strings, template literals and regular expressions blanked, so every offset and line
     * stays and only code is left to read.
     */
    private static function blanked(string $text): string
    {
        $out = $text;
        $length = strlen($text);
        $last = '';
        $i = 0;

        while ($i < $length) {
            $c = $text[$i];
            $next = $text[$i + 1] ?? '';
            $end = self::literalEnd($text, $i, $c, $next, $last);

            if ($end === null) {
                $last = ctype_space($c) ? $last : $c;
                $i++;

                continue;
            }

            for ($k = $i; $k < $end; $k++) {
                $out[$k] = $out[$k] === "\n" ? "\n" : ' ';
            }

            $isComment = $c === '/' && ($next === '/' || $next === '*');
            $last = $isComment ? $last : 'x';
            $i = $end;
        }

        return $out;
    }

    /**
     * Where the comment, string, template or regular expression that starts at the offset ends, or null when none does.
     */
    private static function literalEnd(string $text, int $i, string $c, string $next, string $last): int|null
    {
        $length = strlen($text);

        if ($c === '/' && $next === '/') {
            $end = strpos($text, "\n", $i);

            if ($end === false) {
                return $length;
            }

            return $end;
        }

        if ($c === '/' && $next === '*') {
            $end = strpos($text, '*/', $i + 2);

            if ($end === false) {
                return $length;
            }

            return $end + 2;
        }

        if ($c === '"' || $c === "'") {
            return self::stringEnd($text, $i, $c);
        }

        if ($c === '`') {
            return self::templateEnd($text, $i);
        }

        if ($c === '/' && self::startsRegex($text, $i, $last)) {
            return self::regexEnd($text, $i);
        }

        return null;
    }

    /**
     * @param  string  $text
     * @param  int  $i
     * @param  string  $quote
     * @return int
     */
    private static function stringEnd(string $text, int $i, string $quote): int
    {
        $length = strlen($text);

        for ($j = $i + 1; $j < $length && $text[$j] !== "\n"; $j++) {
            if ($text[$j] === '\\') {
                $j++;
            } elseif ($text[$j] === $quote) {
                return $j + 1;
            }
        }

        return min($j, $length);
    }

    /**
     * @param  string  $text
     * @param  int  $i
     * @return int
     */
    private static function templateEnd(string $text, int $i): int
    {
        $length = strlen($text);

        for ($j = $i + 1; $j < $length; $j++) {
            if ($text[$j] === '\\') {
                $j++;
            } elseif ($text[$j] === '`') {
                return $j + 1;
            } elseif ($text[$j] === '$' && ($text[$j + 1] ?? '') === '{') {
                $j = self::expressionEnd($text, $j + 2) - 1;
            }
        }

        return $length;
    }

    /**
     * @param  string  $text
     * @param  int  $from
     * @return int
     */
    private static function expressionEnd(string $text, int $from): int
    {
        $length = strlen($text);
        $depth = 1;

        for ($j = $from; $j < $length; $j++) {
            $c = $text[$j];

            if ($c === '{') {
                $depth++;
            } elseif ($c === '}' && --$depth === 0) {
                return $j + 1;
            } elseif ($c === '`') {
                $j = self::templateEnd($text, $j) - 1;
            } elseif ($c === '"' || $c === "'") {
                $j = self::stringEnd($text, $j, $c) - 1;
            }
        }

        return $length;
    }

    /**
     * @param  string  $text
     * @param  int  $i
     * @param  string  $last
     * @return bool
     */
    private static function startsRegex(string $text, int $i, string $last): bool
    {
        if ($last === '' || str_contains('(,=:[!&|?{};+-*%<>~^', $last)) {
            return true;
        }

        $before = substr($text, max(0, $i - 10), min(10, $i));

        return self::regexMatch('/(?:return|typeof)\s*$/', $before) === 1;
    }

    /**
     * @param  string  $text
     * @param  int  $i
     * @return int|null
     */
    private static function regexEnd(string $text, int $i): int|null
    {
        $length = strlen($text);
        $inClass = false;

        for ($j = $i + 1; $j < $length && $text[$j] !== "\n"; $j++) {
            if ($text[$j] === '\\') {
                $j++;
            } elseif ($text[$j] === '[') {
                $inClass = true;
            } elseif ($text[$j] === ']') {
                $inClass = false;
            } elseif ($text[$j] === '/' && ! $inClass) {
                $end = $j + 1;

                while ($end < $length && ctype_alpha($text[$end])) {
                    $end++;
                }

                return $end;
            }
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
