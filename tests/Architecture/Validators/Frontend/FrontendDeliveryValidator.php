<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * How browser code reaches the server. A fact is "line, tab, fault" for a raw fetch call, an import of axios, a header
 * literal that dispatches page reads, a replaced router function, a hand-grown page array, counted pages, a made
 * request key, or shared busy or draft state. Echo and the presence heartbeat may call fetch.
 *
 * @extends CodeValidator<string>
 */
final readonly class FrontendDeliveryValidator extends CodeValidator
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
     * The fetch files.
     */
    private const array FETCH_FILES = [
        '/resources/js/shared/echo.ts',
        '/resources/js/composables/usePresenceHeartbeat.ts',
    ];

    /**
     * The not headers.
     */
    private const array NOT_HEADERS = [
        'if',
        'while',
        'for',
        'switch',
    ];

    /**
     * The fetch requests.
     */
    public const string FETCH_REQUESTS = 'page-owned requests use Inertia';

    /**
     * The script block.
     */
    private const string SCRIPT_BLOCK = '~<script\b([^>]*)>(.*?)</script>~s';

    /**
     * The reply names.
     */
    private const string REPLY_NAMES = '~^(reply|response|rows|result|results|fetched|loaded|arrived)$~i';

    /**
     * The busy names.
     */
    private const string BUSY_NAMES = '~busy|pressed|sending|submitting|processing~i';

    /**
     * The store names.
     */
    private const string STORE_NAMES = '~draft|cache|remembered|rows~i';

    /**
     * The chain.
     */
    private const string CHAIN = '(?:\s*\??\.\s*[\w$]+|\s*\[[^\]]*\])*';

    /**
     * The resolver pages.
     */
    private const string RESOLVER_PAGES = '/resources/js/components/projects/RepositoryPicker.vue';

    /**
     * The keyed post.
     */
    private const string KEYED_POST = '/resources/js/framework/keyedPost.ts';

    /**
     * The router replaced.
     */
    public const string ROUTER_REPLACED = 'pass visit options to createInertiaApp '
        .'instead of replacing a router function';

    /**
     * The grown array.
     */
    public const string GROWN_ARRAY = 'show the server\'s rows with Inertia\'s InfiniteScroll or a computed list, '
        .'not a grown array';

    /**
     * The page counted.
     */
    public const string PAGE_COUNTED = 'let the paginator or Inertia\'s InfiniteScroll move to the next page '
        .'instead of counting';

    /**
     * The page address.
     */
    public const string PAGE_ADDRESS = 'let the paginator or Inertia\'s InfiniteScroll build the next page address';

    /**
     * The request key.
     */
    public const string REQUEST_KEY = 'send a keyed write with useKeyedForm instead of making a request key';

    /**
     * The busy flag.
     */
    public const string BUSY_FLAG = 'read busy and pressed state from useForm or useKeyedForm, not a shared flag';

    /**
     * The draft store.
     */
    public const string DRAFT_STORE = 'remember drafts with useRememberedRef instead of a module-level store';

    /**
     * The masked.
     */
    private const string MASKED = '~("(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`)'
        .'|//[^\n]*|/\*.*?\*/~s';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'frontend-delivery:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.js',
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

        foreach (self::scriptsOf($file) as [$script, $base, $isPerInstance]) {
            foreach (self::faultsIn($file->path, $script, $isPerInstance) as [$offset, $fault]) {
                $faults[] = [
                    1 + substr_count($file->code, "\n", 0, $base + $offset),
                    $fault,
                ];
            }
        }

        usort($faults, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_map(fn (array $fault) => $fault[0]."\t".$fault[1], $faults);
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
        return 'Send page requests through Inertia, read page data from named props and keep Inertia\'s router reload.';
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
     * @return list<array{string, int, bool}> the text of each script, where it starts in the file and whether it is a
     *                                        script setup, which belongs to one component instance
     */
    private static function scriptsOf(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, '.vue')) {
            return [
                [
                    $file->code,
                    0,
                    false,
                ],
            ];
        }

        self::regexMatchAll(self::SCRIPT_BLOCK, $file->code, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $scripts = [];

        foreach ($blocks as [, [$attributes], [$script, $start]]) {
            if (is_string($attributes) && is_string($script) && is_int($start)) {
                $scripts[] = [
                    $script,
                    $start,
                    self::regexMatch('~\bsetup\b~', $attributes) === 1,
                ];
            }
        }

        return $scripts;
    }

    /**
     * The code with each comment blanked and, when asked, the inside of each string blanked too; every length stays.
     */
    private static function masked(string $script, bool $hasBlankStrings): string
    {
        return self::regexReplaceCallback(
            self::MASKED,
            fn (array $found) => self::maskOf($found, $hasBlankStrings),
            $script,
        );
    }

    /**
     * @param  array<array-key, string>  $found
     * @param  bool  $hasBlankStrings
     * @return string
     */
    private static function maskOf(array $found, bool $hasBlankStrings): string
    {
        $isString = ($found[1] ?? '') !== '';

        if ($isString && ! $hasBlankStrings) {
            return $found[0];
        }

        if (! $isString) {
            return self::regexReplace('~[^\n]~', ' ', $found[0]);
        }

        $quote = $found[0][0];
        $inside = substr($found[0], 1, -1);

        return $quote.self::regexReplace('~[^\n]~', ' ', $inside).$quote;
    }

    /**
     * @param  string  $path
     * @param  string  $script
     * @param  bool  $isPerInstance
     * @return list<array{int, string}> the place and the fault of each finding of one script
     */
    private static function faultsIn(string $path, string $script, bool $isPerInstance): array
    {
        $clean = self::masked($script, false);
        $bare = self::masked($script, true);
        $routers = self::routerNames($clean);

        $faults = array_map(fn (int $offset) => [
            $offset,
            self::FETCH_REQUESTS,
        ], self::axiosImports($clean));

        $others = [];

        if (! self::isFetchAllowed($path)) {
            $others = [
                ...$others,
                ...self::fetchCalls($bare),
            ];
        }

        $others = [
            ...$others,
            ...self::headerLiterals($clean),
            ...self::routerReplacements($bare, $routers),
        ];

        if (! self::doesPathEndWith($path, self::RESOLVER_PAGES)) {
            $others = [
                ...$others,
                ...self::grownArrays($bare),
            ];
        }

        $others = [
            ...$others,
            ...self::countedPages($bare),
            ...self::pageAddresses($clean),
        ];

        if (! self::doesPathEndWith($path, self::KEYED_POST)) {
            $others = [
                ...$others,
                ...self::requestKeys($clean),
            ];
        }

        if (! $isPerInstance) {
            $others = [
                ...$others,
                ...self::sharedState($bare),
            ];
        }

        usort($others, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return [
            ...$faults,
            ...$others,
        ];
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isFetchAllowed(string $path): bool
    {
        $normal = str_replace('\\', '/', $path);

        return array_any(self::FETCH_FILES, fn (string $allowed) => str_ends_with($normal, $allowed));
    }

    /**
     * @param  string  $clean
     * @return list<string> the names the router of Inertia is imported as
     */
    private static function routerNames(string $clean): array
    {
        $pattern = '~import\s*(?:type\s+)?(?:[\w$]+\s*,\s*)?\{([^}]*)\}\s*from\s*[\'"]@inertiajs/vue3[\'"]~';

        self::regexMatchAll($pattern, $clean, $imports);

        $names = [];

        foreach ($imports[1] as $specifiers) {
            foreach (explode(',', $specifiers) as $specifier) {
                if (self::regexMatch('~^\s*router(?:\s+as\s+([\w$]+))?\s*$~', $specifier, $found) === 1) {
                    $names[] = $found[1] ?? 'router';
                }
            }
        }

        return $names;
    }

    /**
     * @param  string  $clean
     * @return list<int>
     */
    private static function axiosImports(string $clean): array
    {
        $pattern = '~(?<![\w$.])import\s*(?:[^\'";]*?\s*from\s*)?[\'"]axios[\'"]~';

        self::regexMatchAll($pattern, $clean, $found, PREG_OFFSET_CAPTURE);

        return array_column($found[0], 1);
    }

    /**
     * @param  string  $clean
     * @return list<array{int, string}>
     */
    private static function headerLiterals(string $clean): array
    {
        $offsets = self::offsetsOf('~(["\'`])(x-journal-chat-dock|x-journal-loader)\1~i', $clean);

        return array_map(fn (int $offset) => [
            $offset,
            'page reads use named props',
        ], $offsets);
    }

    /**
     * @param  string  $path
     * @param  string  $ending
     * @return bool
     */
    private static function doesPathEndWith(string $path, string $ending): bool
    {
        return str_ends_with(str_replace('\\', '/', $path), $ending);
    }

    /**
     * An assignment to a property of the router, or Object.assign and Object.defineProperty on the router itself.
     *
     * @param  string  $bare
     * @param  list<string>  $routers
     * @return list<array{int, string}>
     */
    private static function routerReplacements(string $bare, array $routers): array
    {
        $assigned = '~(?<![\w$.])([\w$]+)\s*(?:\.\s*[\w$]+|\[[^\]]*\])\s*=(?![=>])~';
        $objectCall = '~(?<![\w$.])Object\s*\.\s*(?:assign|defineProperty)\s*\(\s*([\w$]+)\s*[,)]~';
        $faults = [];

        foreach ([
            $assigned,
            $objectCall,
        ] as $pattern) {
            self::regexMatchAll($pattern, $bare, $found, PREG_OFFSET_CAPTURE);

            foreach ($found[1] as $index => [$name]) {
                if (in_array($name, $routers, true)) {
                    $faults[] = [
                        $found[0][$index][1],
                        self::ROUTER_REPLACED,
                    ];
                }
            }
        }

        return $faults;
    }

    /**
     * A push of a reply's spread rows, or a list assigned an array literal that spreads them.
     *
     * @param  string  $bare
     * @return list<array{int, string}>
     */
    private static function grownArrays(string $bare): array
    {
        $name = '(?<![\w$.])[\w$]+'.self::CHAIN;
        $push = '~'.$name.'\s*\??\.\s*push\s*\(((?:[^()]|\((?:[^()]|\([^()]*\))*\))*)\)~';
        $literal = '~(?<![\w$.])([\w$]+'.self::CHAIN.')\s*=(?![=>])\s*\[([^\]]*)\]~';
        $faults = [];

        self::regexMatchAll($push, $bare, $pushes, PREG_OFFSET_CAPTURE);

        foreach ($pushes[1] as $index => [$arguments]) {
            if (self::spreadsReply($arguments)) {
                $faults[] = [
                    $pushes[0][$index][1],
                    self::GROWN_ARRAY,
                ];
            }
        }

        self::regexMatchAll($literal, $bare, $literals, PREG_OFFSET_CAPTURE);

        foreach ($literals[2] as $index => [$elements]) {
            $offset = $literals[0][$index][1];

            $isDeclaration = self::regexMatch(
                '~\b(?:const|let|var)\s+$~',
                substr($bare, max(0, $offset - 8), min(8, $offset)),
            ) === 1;

            if (! $isDeclaration && self::spreadsReply($elements)) {
                $faults[] = [
                    $offset,
                    self::GROWN_ARRAY,
                ];
            }
        }

        return $faults;
    }

    /**
     * @param  string  $elements
     * @return bool
     */
    private static function spreadsReply(string $elements): bool
    {
        self::regexMatchAll('~(?:^|,)\s*\.\.\.\s*([\w$]+)~', $elements, $spreads);

        return array_any($spreads[1], fn (string $name) => self::regexMatch(self::REPLY_NAMES, $name) === 1);
    }

    /**
     * page + 1 and cursor + 1: the next page worked out by arithmetic.
     *
     * @param  string  $bare
     * @return list<array{int, string}>
     */
    private static function countedPages(string $bare): array
    {
        $pattern = '~(?<![\w$.])(?:[\w$]+\s*\.\s*)*(?:page|cursor|offset|pageNumber|nextPage)'
            .'(?:\s*\.\s*value)*\s*\+\s*1(?![\w$.])~i';

        return array_map(fn (int $offset) => [
            $offset,
            self::PAGE_COUNTED,
        ], self::offsetsOf($pattern, $bare));
    }

    /**
     * @param  string  $clean
     * @return list<array{int, string}>
     */
    private static function pageAddresses(string $clean): array
    {
        $offsets = self::offsetsOf('~[?&](?:page|cursor)=~', $clean);

        return array_map(fn (int $offset) => [
            $offset,
            self::PAGE_ADDRESS,
        ], $offsets);
    }

    /**
     * @param  string  $clean
     * @return list<array{int, string}>
     */
    private static function requestKeys(string $clean): array
    {
        $offsets = self::offsetsOf('~(["\'`])idempotency-key\1~i', $clean);

        return array_map(fn (int $offset) => [
            $offset,
            self::REQUEST_KEY,
        ], $offsets);
    }

    /**
     * Where each match of the pattern starts in the text.
     *
     * @param  string  $pattern
     * @param  string  $text
     * @return list<int>
     */
    private static function offsetsOf(string $pattern, string $text): array
    {
        self::regexMatchAll($pattern, $text, $found, PREG_OFFSET_CAPTURE);

        $offsets = [];

        foreach ($found[0] ?? [] as $match) {
            if (is_array($match) && is_int($match[1] ?? null)) {
                $offsets[] = $match[1];
            }
        }

        return $offsets;
    }

    /**
     * What a module-level declaration holds for every page and user: busy flags, or an empty store of drafts.
     *
     * @param  string  $bare
     * @return list<array{int, string}>
     */
    private static function sharedState(string $bare): array
    {
        $pattern = '~(?<![\w$.])(?:const|let|var)\s+([\w$]+)\s*(?::[^=;\n]+)?=(?![=>])\s*~';

        self::regexMatchAll($pattern, $bare, $declared, PREG_OFFSET_CAPTURE);

        $faults = [];

        foreach ($declared[0] as $index => [$text, $offset]) {
            if (! self::isTopLevel($bare, $offset)) {
                continue;
            }

            [$name, $at] = $declared[1][$index];
            $fault = self::sharedStateFault($name, substr($bare, $offset + strlen($text)));

            if ($fault !== '') {
                $faults[] = [
                    $at,
                    $fault,
                ];
            }
        }

        return $faults;
    }

    /**
     * @param  string  $bare
     * @param  int  $offset
     * @return bool
     */
    private static function isTopLevel(string $bare, int $offset): bool
    {
        $before = substr($bare, 0, $offset);

        return substr_count($before, '{') + substr_count($before, '(') + substr_count($before, '[')
            === substr_count($before, '}') + substr_count($before, ')') + substr_count($before, ']');
    }

    /**
     * @param  string  $name
     * @param  string  $initial  the code from the start of the initial value
     * @return string the fault, empty when the declaration is fine
     */
    private static function sharedStateFault(string $name, string $initial): string
    {
        $wrapped = false;
        $state = '~^(?:ref|reactive|shallowRef|shallowReactive)\s*(?:<[^()]*?>)?\s*\(\s*~';

        while (self::regexMatch($state, $initial, $call) === 1) {
            $wrapped = true;
            $initial = substr($initial, strlen($call[0]));
        }

        $isContainer = self::regexMatch('~^(?:\[|new\s+(?:Map|Set)\b)~', $initial) === 1;

        if (self::regexMatch(self::BUSY_NAMES, $name) === 1 && ($wrapped || $isContainer)) {
            return self::BUSY_FLAG;
        }

        $empty = '~^(?:\[\s*\]|new\s+(?:Map|Set)\s*(?:<[^()]*?>)?\s*(?:\(\s*\)|(?![<(])))~';

        $isEmpty = self::regexMatch($empty, $initial) === 1;

        if (self::regexMatch(self::STORE_NAMES, $name) === 1 && $isContainer && $isEmpty) {
            return self::DRAFT_STORE;
        }

        return '';
    }

    /**
     * @param  string  $bare
     * @return list<array{int, string}>
     */
    private static function fetchCalls(string $bare): array
    {
        $events = self::fetchNameEvents($bare);
        $shadows = self::shadowedNames($bare);
        $faults = [];

        self::regexMatchAll('~(?<![\w$.])([\w$]+)\s*(?:<[^()]*?>)?\s*\(~', $bare, $calls, PREG_OFFSET_CAPTURE);

        foreach ($calls[1] as [$name, $offset]) {
            $isCall = in_array($name, self::fetchNamesAt($events, $offset), true)
                && ! self::isDeclaration($bare, $offset)
                && ! self::isShadowed($shadows, $name, $offset);

            if ($isCall) {
                $faults[] = [
                    $offset,
                    self::FETCH_REQUESTS,
                ];
            }
        }

        $windowed = '~(?<![\w$.])(?:window|globalThis)\.fetch\s*(?:<[^()]*?>)?\s*\(~';

        self::regexMatchAll($windowed, $bare, $direct, PREG_OFFSET_CAPTURE);

        foreach ($direct[0] as [, $offset]) {
            $faults[] = [
                $offset,
                self::FETCH_REQUESTS,
            ];
        }

        return $faults;
    }

    /**
     * Where a declaration makes a name hold fetch or stop holding it, in the order they stand.
     *
     * @param  string  $bare
     * @return list<array{int, string, bool}> the place, the name and whether it holds fetch from there on
     */
    private static function fetchNameEvents(string $bare): array
    {
        $pattern = '~(?<![\w$.])(?:const|let|var)\s+([\w$]+)\s*(?::[^=;\n]+)?=(?![=>])~';

        self::regexMatchAll($pattern, $bare, $declared, PREG_OFFSET_CAPTURE);

        $events = [];

        foreach ($declared[0] as $index => [$text, $offset]) {
            $afterwards = substr($bare, $offset + strlen($text), 80);

            $holdsFetch = self::regexMatch(
                '~^\s*((?:window|globalThis)\.fetch|[\w$]+)[ \t]*(?:[;,)]|\n|$)~',
                $afterwards,
                $initial,
            ) === 1;

            $holdsFetch = $holdsFetch && self::holdsFetch($events, $initial[1], $offset);

            $events[] = [
                $offset,
                $declared[1][$index][0],
                $holdsFetch,
            ];
        }

        return $events;
    }

    /**
     * @param  list<array{int, string, bool}>  $events
     * @param  string  $initial
     * @param  int  $offset
     * @return bool
     */
    private static function holdsFetch(array $events, string $initial, int $offset): bool
    {
        return str_ends_with($initial, '.fetch') || in_array($initial, self::fetchNamesAt($events, $offset), true);
    }

    /**
     * @param  list<array{int, string, bool}>  $events
     * @param  int  $offset
     * @return list<string>
     */
    private static function fetchNamesAt(array $events, int $offset): array
    {
        $names = ['fetch' => true];

        foreach ($events as [$at, $name, $holdsFetch]) {
            if ($at >= $offset) {
                continue;
            }

            if ($holdsFetch) {
                $names[$name] = true;
            } else {
                unset($names[$name]);
            }
        }

        return array_keys($names);
    }

    /**
     * @param  string  $bare
     * @param  int  $offset
     * @return bool
     */
    private static function isDeclaration(string $bare, int $offset): bool
    {
        $before = substr($bare, max(0, $offset - 12), min(12, $offset));

        return self::regexMatch('~\bfunction\s*\*?\s*$~', $before) === 1;
    }

    /**
     * The bodies of the functions that take a parameter of the name, where the name is that parameter.
     *
     * @param  string  $bare
     * @return list<array{string, int, int}> the name, and where the body begins and ends
     */
    private static function shadowedNames(string $bare): array
    {
        $header = '~(?:function\s*\*?\s*)?([\w$]*)\s*(?:<[^()]*>)?\s*\(([^()]*(?:\([^()]*\)[^()]*)*)\)'
            .'\s*(?::[^{;=]*?)?\s*(?:=>\s*)?\{~';

        self::regexMatchAll($header, $bare, $found, PREG_OFFSET_CAPTURE);

        $shadows = [];

        foreach ($found[0] as $index => [$text, $offset]) {
            if (in_array($found[1][$index][0], self::NOT_HEADERS, true)) {
                continue;
            }

            self::regexMatchAll('~(?:^|,)\s*(?:\.\.\.)?([\w$]+)\s*(?=[:?=,]|$)~', $found[2][$index][0], $names);

            $open = $offset + strlen($text) - 1;
            $close = self::closing($bare, $open);

            foreach ($names[1] as $name) {
                $shadows[] = [
                    $name,
                    $open,
                    $close,
                ];
            }
        }

        return $shadows;
    }

    /**
     * @param  list<array{string, int, int}>  $shadows
     * @param  string  $name
     * @param  int  $offset
     * @return bool
     */
    private static function isShadowed(array $shadows, string $name, int $offset): bool
    {
        return array_any(
            $shadows,
            fn (array $shadow) => $shadow[0] === $name && $shadow[1] < $offset && $offset < $shadow[2],
        );
    }

    /**
     * @param  string  $text
     * @param  int  $open
     * @return int
     */
    private static function closing(string $text, int $open): int
    {
        $depth = 0;
        $length = strlen($text);

        for ($location = $open; $location < $length; $location++) {
            $depth += match ($text[$location]) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };

            if ($depth === 0) {
                return $location;
            }
        }

        return $length;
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
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/NativeDelivery';
                $validator = FrontendDeliveryValidator::class;

                return [
                    new FixtureCase('raw fetch aliases header dispatch and replaced reload are reported', [
                        $folder.'/Transport',
                    ], [
                        $folder."/Transport/Fetching.vue:4\t".$validator::FETCH_REQUESTS,
                        $folder."/Transport/Header.ts:3\tpage reads use named props",
                        $folder."/Transport/Header.ts:5\t".$validator::ROUTER_REPLACED,
                    ]),
                    new FixtureCase('a replaced router function is reported and visit options are not', [
                        $folder.'/Replacing.ts',
                        $folder.'/NativeVisit.ts',
                    ], [
                        $folder."/Replacing.ts:3\t".$validator::ROUTER_REPLACED,
                        $folder."/Replacing.ts:4\t".$validator::ROUTER_REPLACED,
                    ]),
                    new FixtureCase('a hand-grown page array, page counting and a made page address are reported', [
                        $folder.'/Growing.vue',
                        $folder.'/Paged.vue',
                    ], [
                        $folder."/Growing.vue:8\t".$validator::GROWN_ARRAY,
                        $folder."/Growing.vue:9\t".$validator::GROWN_ARRAY,
                        $folder."/Growing.vue:10\t".$validator::PAGE_COUNTED,
                        $folder."/Growing.vue:11\t".$validator::PAGE_ADDRESS,
                    ]),
                    new FixtureCase('a shared busy flag and a made request key are reported and a keyed form is not', [
                        $folder.'/Sending.vue',
                        $folder.'/KeyedForm.vue',
                    ], [
                        $folder."/Sending.vue:4\t".$validator::BUSY_FLAG,
                        $folder."/Sending.vue:11\t".$validator::REQUEST_KEY,
                    ]),
                    new FixtureCase('a module-level store of drafts is reported and a remembered draft is not', [
                        $folder.'/Draft.ts',
                        $folder.'/RememberedDraft.ts',
                    ], [$folder."/Draft.ts:1\t".$validator::DRAFT_STORE]),
                ];
            }

            #[TimeLimit(seconds: 20, reason: 'It reads Vue and TypeScript in core and domains.')]
            public function test_browser_page_requests_use_native_transport(): void
            {
                $this->assertNoResults(CodeValidatorRegistry::findingsOf(FrontendDeliveryValidator::class));
            }

            public function test_raw_fetch_aliases_header_dispatch_and_replaced_reload_are_reported(): void
            {
                $folder = 'tests/Fixtures/NativeDelivery/Transport';
                $facts = CodeValidatorRegistry::findingsByFile(FrontendDeliveryValidator::class, [base_path($folder)]);

                ksort($facts);

                $findings = str_replace(base_path().'/', '', self::faultLines($facts));

                $locations = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

                $this->assertSame(
                    [
                        "{$folder}/Fetching.vue:4",
                        "{$folder}/Header.ts:3",
                        "{$folder}/Header.ts:5",
                    ],
                    $locations,
                );
            }
        };
    }
}
