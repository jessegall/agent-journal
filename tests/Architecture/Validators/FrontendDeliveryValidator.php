<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * How browser code reaches the server. A fact is "line, tab, fault" for a raw fetch call (also through a name that
 * holds fetch), an import of axios, a header literal that dispatches page reads, or an assignment that replaces the
 * reload of Inertia's router. Echo and the presence heartbeat may call fetch.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class FrontendDeliveryValidator extends ArchitectureValidator
{
    private const string SHELL = 'resources/js';

    private const array LEFT_OUT = ['generated', 'routes', 'actions', 'wayfinder', 'testing'];

    private const array LEFT_OUT_NAMES = ['.test.ts', '.spec.ts', '.d.ts', 'Testing.ts'];

    private const array FETCH_FILES = ['/resources/js/echo.ts', '/resources/js/composables/usePresenceHeartbeat.ts'];

    private const array NOT_HEADERS = ['if', 'while', 'for', 'switch'];

    private const string FETCH_REQUESTS = 'page-owned requests use Inertia';

    private const string SCRIPT_BLOCK = '~<script\b[^>]*>(.*?)</script>~s';

    private const string MASKED = '~("(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`)'
        .'|//[^\n]*|/\*.*?\*/~s';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'frontend-delivery:1';
    }

    public function fileNames(): array
    {
        return ['*.js', '*.ts', '*.vue'];
    }

    public function paths(): array
    {
        return [
            base_path(self::SHELL),
            ...self::pathsMatching(base_path('domain/*/resources/js')),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        if (self::isLeftOut($file->path)) {
            return [];
        }

        $faults = [];

        foreach (self::scriptsOf($file->path, $file->code) as [$script, $base]) {
            foreach (self::faultsIn($file->path, $script) as [$offset, $fault]) {
                $faults[] = [1 + substr_count($file->code, "\n", 0, $base + $offset), $fault];
            }
        }

        usort($faults, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_map(fn (array $fault) => $fault[0]."\t".$fault[1], $faults);
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string> each finding as "file:line, tab, fault"
     */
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

    public function message(): string
    {
        return 'Send page requests through Inertia, read page data from named props and keep Inertia\'s router reload.';
    }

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

    private static function relative(string $path): string
    {
        $prefix = base_path().'/';

        return str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : $path;
    }

    /**
     * @return list<array{string, int}> the text of each script and where it starts in the file
     */
    private static function scriptsOf(string $path, string $code): array
    {
        if (! str_ends_with($path, '.vue')) {
            return [[$code, 0]];
        }

        self::regexMatchAll(self::SCRIPT_BLOCK, $code, $blocks, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $block) => [$block[0], $block[1]], $blocks[1]);
    }

    /**
     * The code with each comment blanked and, when asked, the inside of each string blanked too; every length stays.
     */
    private static function masked(string $script, bool $blankStrings): string
    {
        return self::regexReplaceCallback(
            self::MASKED,
            fn (array $found) => self::maskOf($found, $blankStrings),
            $script,
        );
    }

    /**
     * @param  array<array-key, string>  $found
     */
    private static function maskOf(array $found, bool $blankStrings): string
    {
        $isString = ($found[1] ?? '') !== '';

        if ($isString && ! $blankStrings) {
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
     * @return list<array{int, string}> the place and the fault of each finding of one script
     */
    private static function faultsIn(string $path, string $script): array
    {
        $clean = self::masked($script, false);
        $bare = self::masked($script, true);
        $routers = self::routerNames($clean);
        $faults = array_map(fn (int $offset) => [$offset, self::FETCH_REQUESTS], self::axiosImports($clean));

        $others = [];

        if (! self::isFetchAllowed($path)) {
            $others = [...$others, ...self::fetchCalls($bare)];
        }

        $others = [...$others, ...self::headerLiterals($clean), ...self::reloadAssignments($bare, $routers)];

        usort($others, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return [...$faults, ...$others];
    }

    private static function isFetchAllowed(string $path): bool
    {
        $normal = str_replace('\\', '/', $path);

        return array_any(self::FETCH_FILES, fn (string $allowed) => str_ends_with($normal, $allowed));
    }

    /**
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
     * @return list<int>
     */
    private static function axiosImports(string $clean): array
    {
        $pattern = '~(?<![\w$.])import\s*(?:[^\'";]*?\s*from\s*)?[\'"]axios[\'"]~';
        self::regexMatchAll($pattern, $clean, $found, PREG_OFFSET_CAPTURE);

        return array_column($found[0], 1);
    }

    /**
     * @return list<array{int, string}>
     */
    private static function headerLiterals(string $clean): array
    {
        self::regexMatchAll('~(["\'`])(x-journal-chat-dock|x-journal-loader)\1~i', $clean, $found, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $literal) => [$literal[1], 'page reads use named props'], $found[0]);
    }

    /**
     * @param  list<string>  $routers
     * @return list<array{int, string}>
     */
    private static function reloadAssignments(string $bare, array $routers): array
    {
        self::regexMatchAll('~(?<![\w$.])([\w$]+)\.reload\s*=(?![=>])~', $bare, $found, PREG_OFFSET_CAPTURE);

        $faults = [];

        foreach ($found[1] as $index => [$name]) {
            if (in_array($name, $routers, true)) {
                $faults[] = [$found[0][$index][1], "preserve Inertia's reload implementation"];
            }
        }

        return $faults;
    }

    /**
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
                $faults[] = [$offset, self::FETCH_REQUESTS];
            }
        }

        $windowed = '~(?<![\w$.])(?:window|globalThis)\.fetch\s*(?:<[^()]*?>)?\s*\(~';
        self::regexMatchAll($windowed, $bare, $direct, PREG_OFFSET_CAPTURE);

        foreach ($direct[0] as [, $offset]) {
            $faults[] = [$offset, self::FETCH_REQUESTS];
        }

        return $faults;
    }

    /**
     * Where a declaration makes a name hold fetch or stop holding it, in the order they stand.
     *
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
            $events[] = [$offset, $declared[1][$index][0], $holdsFetch];
        }

        return $events;
    }

    /**
     * @param  list<array{int, string, bool}>  $events
     */
    private static function holdsFetch(array $events, string $initial, int $offset): bool
    {
        return str_ends_with($initial, '.fetch') || in_array($initial, self::fetchNamesAt($events, $offset), true);
    }

    /**
     * @param  list<array{int, string, bool}>  $events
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

    private static function isDeclaration(string $bare, int $offset): bool
    {
        $before = substr($bare, max(0, $offset - 12), min(12, $offset));

        return self::regexMatch('~\bfunction\s*\*?\s*$~', $before) === 1;
    }

    /**
     * The bodies of the functions that take a parameter of the name, where the name is that parameter.
     *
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
                $shadows[] = [$name, $open, $close];
            }
        }

        return $shadows;
    }

    /**
     * @param  list<array{string, int, int}>  $shadows
     */
    private static function isShadowed(array $shadows, string $name, int $offset): bool
    {
        return array_any(
            $shadows,
            fn (array $shadow) => $shadow[0] === $name && $shadow[1] < $offset && $offset < $shadow[2],
        );
    }

    private static function closing(string $text, int $open): int
    {
        $depth = 0;
        $length = strlen($text);

        for ($place = $open; $place < $length; $place++) {
            $depth += match ($text[$place]) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };

            if ($depth === 0) {
                return $place;
            }
        }

        return $length;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('raw fetch aliases header dispatch and replaced reload are reported', ['tests/Fixtures/NativeDelivery/Transport'], ['tests/Fixtures/NativeDelivery/Transport/Fetching.vue:4	page-owned requests use Inertia', 'tests/Fixtures/NativeDelivery/Transport/Header.ts:3	page reads use named props', 'tests/Fixtures/NativeDelivery/Transport/Header.ts:5	preserve Inertia\'s reload implementation'])];
            }

            #[TimeLimit(seconds: 20, reason: 'It reads Vue and TypeScript in core and domains.')]
            public function test_browser_page_requests_use_native_transport(): void
            {
                $this->assertNoResults(ArchitectureTester::findingsOf(FrontendDeliveryValidator::class));
            }

            public function test_raw_fetch_aliases_header_dispatch_and_replaced_reload_are_reported(): void
            {
                $folder = 'tests/Fixtures/NativeDelivery/Transport';
                $facts = ArchitectureTester::findingsByFile(FrontendDeliveryValidator::class, [base_path($folder)]);
                ksort($facts);
                $findings = str_replace(base_path().'/', '', self::faultLines($facts));

                $locations = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

                $this->assertSame(
                    ["{$folder}/Fetching.vue:4", "{$folder}/Header.ts:3", "{$folder}/Header.ts:5"],
                    $locations,
                );
            }
        };
    }
}
