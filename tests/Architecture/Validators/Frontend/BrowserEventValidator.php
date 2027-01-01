<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use App\Http\Live\LiveValueShown;
use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\BroadcastReader;
use Tests\Architecture\Support\BrowserEventReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The names the browser listens for and the names the server broadcasts fit each other: a listener for a name without
 * its dot or that nothing sends, a broadcast nothing listens for, and a name that cannot be told from the source.
 *
 * A wrapper around a listener, whose name is its own parameter, is judged where it is called.
 *
 * @extends CodeValidator<array<string, mixed>>
 */
final readonly class BrowserEventValidator extends CodeValidator
{
    /**
     * The calls that listen for what the server sends, with the argument that names it.
     */
    private const array LISTENERS = ['listen' => '0', 'useViewerEvent' => '0'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'browser-events:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/BroadcastReader.php'),
            base_path('tests/Architecture/Support/BrowserEventReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.php', '*.ts', '*.vue', '*.js'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
            base_path('resources/js'),
            ...self::domainFolders('resources/js'),
            ...self::packageFolders('vendor/journal/*'),
            ...self::packageFolders('tests/Fixtures/Packages/*'),
        ];
    }

    /**
     * The source and script folders of every package under the pattern, so a package's own events are judged too.
     *
     * @return list<string>
     */
    private static function packageFolders(string $pattern): array
    {
        $folders = [];

        foreach (['src', 'domain/*/src', 'resources/js', 'domain/*/resources/js'] as $inside) {
            array_push($folders, ...self::pathsMatching(base_path("{$pattern}/{$inside}")));
        }

        return $folders;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (str_ends_with($path, '.php')) {
            return BroadcastReader::factsOf($file, $path);
        }

        if (preg_match('~\.test\.[jt]s$|/testing/~', $path) === 1) {
            return [];
        }

        return [BrowserEventReader::factsOf($file, $path)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $ofType = static fn (string $type): array => array_values(
            array_filter($all, static fn (array $fact): bool => $fact['type'] === $type),
        );

        $broadcasts = self::broadcastsOf($ofType('class'));
        $heard = self::heardIn($ofType('script'), array_column($ofType('property'), 'name'));
        $findings = $heard['findings'];

        $sent = array_column($ofType('group'), 'name');
        $liveValues = self::liveValuesOf($ofType('class'));
        $eventClasses = [];

        foreach ($broadcasts as $broadcast) {
            if ($broadcast['names'] === null) {
                $eventClasses[] = $broadcast['name'];
            } else {
                array_push($sent, ...$broadcast['names']);
            }
        }

        foreach ($heard['names'] as [$name, $location]) {
            if (in_array(Str::before($name, '@'), $liveValues, true)) {
                continue;
            }

            $fault = self::faultOf($name, $sent, $eventClasses);

            if ($fault !== null) {
                $findings[] = "{$location} {$name} {$fault}";
            }
        }

        $listened = array_map(static fn (array $heardName): string => ltrim($heardName[0], '.'), $heard['names']);

        foreach ($broadcasts as $broadcast) {
            foreach ($broadcast['unheard'] as [$name, $location]) {
                if (! in_array($name, $listened, true)) {
                    $findings[] = "{$location} {$name} is broadcast and no page listens for it";
                }
            }

            array_push($findings, ...$broadcast['unresolved']);
        }

        $findings = array_values(array_unique($findings));

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Listen for a name the server broadcasts, with a dot in front, and remove a broadcast nobody hears.';
    }

    /**
     * The names a script listens for live values by, each without the subject behind the @ that the server adds.
     *
     * @param  list<array<string, mixed>>  $classes
     * @return list<string>
     */
    private static function liveValuesOf(array $classes): array
    {
        $shown = array_filter($classes, static fn (array $class): bool => $class['parent'] === LiveValueShown::class);
        $names = array_merge([], ...array_column($shown, 'valueNames'));

        return array_map(static fn (string $name): string => ".value.{$name}", $names);
    }

    /**
     * What is wrong with a name the browser listens for, or nothing.
     *
     * @param  list<string>  $sent
     * @param  list<string>  $eventClasses
     */
    private static function faultOf(string $name, array $sent, array $eventClasses): string|null
    {
        if (str_starts_with($name, '.')) {
            $isSent = in_array(substr($name, 1), [...$sent, ...$eventClasses], true);

            return $isSent ? null : 'is listened for, and no class sends it';
        }

        $class = 'App\\Events\\'.str_replace('.', '\\', $name);

        if (in_array(ltrim($name, '\\'), $eventClasses, true) || in_array($class, $eventClasses, true)) {
            return null;
        }

        return 'has no dot in front, so Echo listens for an event class of Laravel that nothing sends';
    }

    /**
     * Every class that broadcasts: its name as an event class when it gives none of its own, what it sends, and what
     * of that needs a listener or cannot be told.
     *
     * @param  list<array<string, mixed>>  $classes
     * @return list<array{name: string, names: list<string>|null, unheard: list<array{string, string}>, unresolved: list<string>}>
     */
    private static function broadcastsOf(array $classes): array
    {
        $byName = array_column($classes, null, 'name');
        $broadcasts = [];

        foreach ($classes as $class) {
            if ($class['isAbstract'] && ! $class['hasName']) {
                continue;
            }

            $line = [$class];
            $parent = $class['parent'];

            while ($parent !== null && isset($byName[$parent])) {
                $line[] = $byName[$parent];
                $parent = $byName[$parent]['parent'];
            }

            if (! in_array(true, array_column($line, 'isBroadcast'), true)) {
                continue;
            }

            $namer = array_find($line, static fn (array $one): bool => $one['hasName']);
            $isOwn = $namer !== null && $namer['name'] === $class['name'];

            if ($namer === null) {
                $broadcasts[] = ['name' => $class['name'], 'names' => null, 'unheard' => [], 'unresolved' => []];

                continue;
            }

            $isUnresolved = $isOwn && $namer['names'] === [] && ! $class['isNamedByTheServer'];
            $unresolved = "{$class['location']} unresolved: broadcastAs makes its name while it runs";

            $broadcasts[] = [
                'name' => $class['name'],
                'names' => $namer['names'],
                'unheard' => $isOwn
                    ? array_map(static fn (string $name): array => [$name, $namer['location']], $namer['names'])
                    : [],
                'unresolved' => $isUnresolved ? [$unresolved] : [],
            ];
        }

        return $broadcasts;
    }

    /**
     * Every name the scripts listen for with where it is written, following wrappers to their calls, and what is wrong
     * or cannot be told on the way.
     *
     * @param  list<array<string, mixed>>  $scripts
     * @param  list<string>  $properties
     * @return array{names: list<array{string, string}>, findings: list<string>}
     */
    private static function heardIn(array $scripts, array $properties): array
    {
        $names = [];
        $findings = [];
        $whispered = [];
        $wrappers = [];
        $queue = [];

        foreach ($scripts as $script) {
            foreach ($script['calls'] as $call) {
                if ($call['callee'] === 'whisper' && $call['arguments'][0]['type'] === 'name') {
                    $whispered[] = $call['arguments'][0]['name'];
                }

                if (isset(self::LISTENERS[$call['callee']]) && ($call['isMethod'] === ($call['callee'] === 'listen'))) {
                    $queue[] = [$script, $call, self::LISTENERS[$call['callee']]];
                }
            }
        }

        foreach ($scripts as $script) {
            foreach ($script['calls'] as $call) {
                $value = $call['arguments'][0];

                if ($call['callee'] !== 'listenForWhisper') {
                    continue;
                }

                if ($value['type'] !== 'name') {
                    $findings[] = "{$call['location']} unresolved: the name of the whisper";
                } elseif (! in_array($value['name'], $whispered, true)) {
                    $findings[] = "{$value['location']} {$value['name']} is listened for, and nothing whispers it";
                }
            }
        }

        while ($queue !== []) {
            [$script, $call, $place] = array_shift($queue);
            [$position, $key] = array_pad(explode(':', $place, 2), 2, null);
            $value = $call['arguments'][(int) $position] ?? ['type' => 'unknown', 'text' => 'no argument'];

            if ($key !== null) {
                $value = $value['keys'][$key] ?? $value;
            }

            $pending = [$value];

            while ($pending !== []) {
                $value = array_shift($pending);

                if ($value['type'] === 'import') {
                    $value = self::importedName($value, $script, $scripts) ?? ['type' => 'unknown', 'text' => $value['name']];
                }

                if ($value['type'] === 'list') {
                    array_push($pending, ...$value['items']);
                } elseif ($value['type'] === 'name') {
                    $names[] = [$value['name'], $value['location']];
                } elseif ($value['type'] === 'parameter') {
                    $id = "{$script['path']} {$value['function']} {$value['place']}";

                    if (! isset($wrappers[$id])) {
                        $wrappers[$id] = true;
                        array_push($queue, ...self::callsOf($value['function'], $value['place'], $script, $scripts));
                    }
                } elseif ($call['server'] === null) {
                    $text = $value['text'] ?? 'an object';
                    $findings[] = "{$call['location']} unresolved: {$text}";
                } elseif (! in_array($call['server'], $properties, true)) {
                    $findings[] = "{$call['location']} unresolved: the server has no {$call['server']}";
                }
            }
        }

        return ['names' => $names, 'findings' => $findings];
    }

    /**
     * Every call of the function a script declares, in that script and in each that imports it.
     *
     * @param  array<string, mixed>  $declaring
     * @param  list<array<string, mixed>>  $scripts
     * @return list<array{array<string, mixed>, array<string, mixed>, string}>
     */
    private static function callsOf(string $function, string $place, array $declaring, array $scripts): array
    {
        $calls = [];

        foreach ($scripts as $script) {
            foreach ($script['calls'] as $call) {
                $imported = $call['imported'];

                $isOwn = $script['path'] === $declaring['path'] && $call['callee'] === $function;
                $isImported = $imported !== null
                    && $imported[1] === $function
                    && self::isModuleOf($imported[0], $script['path'], $declaring['path']);

                if (! $call['isMethod'] && ($isOwn || $isImported)) {
                    $calls[] = [$script, $call, $place];
                }
            }
        }

        return $calls;
    }

    /**
     * The constant another script declares under the imported name.
     *
     * @param  array<string, mixed>  $value
     * @param  array<string, mixed>  $importing
     * @param  list<array<string, mixed>>  $scripts
     * @return array<string, mixed>|null
     */
    private static function importedName(array $value, array $importing, array $scripts): array|null
    {
        foreach ($scripts as $script) {
            $constant = $script['constants'][$value['name']] ?? null;

            if ($constant !== null && self::isModuleOf($value['module'], $importing['path'], $script['path'])) {
                return ['type' => 'name', 'name' => $constant[0], 'location' => $constant[1]];
            }
        }

        return null;
    }

    /**
     * Whether the module a script imports is the file: a relative path from the script, or an alias that ends like it.
     */
    private static function isModuleOf(string $module, string $importing, string $file): bool
    {
        $without = (string) preg_replace('~(/index)?\.(ts|js|vue)$~', '', $file);
        $module = (string) preg_replace('~\.(ts|js)$~', '', $module);

        if (str_starts_with($module, '.')) {
            $parts = explode('/', dirname($importing));

            foreach (explode('/', $module) as $part) {
                if ($part === '..') {
                    array_pop($parts);
                } elseif ($part !== '.') {
                    $parts[] = $part;
                }
            }

            return implode('/', $parts) === $without;
        }

        $tail = (string) preg_replace('~^@domain/[^/]+/|^@[^/]*/~', '', $module);

        return str_ends_with($without, '/'.$tail);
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
                $root = 'tests/Fixtures/BrowserEvents';

                return [
                    new FixtureCase(
                        'names without a dot or a sender, broadcasts nobody hears and names made while running are found',
                        [$root],
                        [
                            "{$root}/Broadcasts/Made.php:14 unresolved: broadcastAs makes its name while it runs",
                            "{$root}/Broadcasts/Unheard.php:12 Unheard is broadcast and no page listens for it",
                            "{$root}/js/page.ts:11 unresolved: `.\${kind}`",
                            "{$root}/js/page.ts:13 unresolved: the server has no Menu::missing",
                            "{$root}/js/page.ts:20 .value.missing@room is listened for, and no class sends it",
                            "{$root}/js/page.ts:4 NoDot has no dot in front, so Echo listens for an event class of Laravel that nothing sends",
                            "{$root}/js/page.ts:7 .NobodySends is listened for, and no class sends it",
                        ],
                    ),
                ];
            }
        };
    }
}
