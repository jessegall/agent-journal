<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * What a change has tested as a whole: the suites of the changed domains, every changed test, and of all other tests the
 * ones that reach the change.
 */
final readonly class ChangedSuites
{
    /**
     * The folders in tests that hold no suite: what tests share, and what runs by itself, such as the code rules.
     */
    public const array WITHOUT_SUITE = [
        'tests/Architecture',
        'tests/Everything',
        'tests/Extension',
        'tests/Fixtures',
        'tests/Recordings',
        'tests/Support',
        'tests/bin',
    ];

    /**
     * The most steps from a changed file to a test outside its own domain.
     */
    public const int FARTHEST_REACH = 2;

    /**
     * The suites outside the domains, each with the start of the files it is about. The walks over the screens of the
     * terminal and over the pages take long, so they run for nothing else.
     */
    private const array SUITES = [
        'tests/Engine' => ['app/Engine/'],
        'tests/Drivers' => ['app/Drivers/'],
        'tests/Http' => ['app/Http/'],
        'tests/Mcp' => ['app/Mcp/'],
        'tests/Hooks' => ['rust/', 'resources/shell/'],
        'tests/Install' => ['installer/', 'compose', '.docker/'],
        'tests/Tools' => ['tools/'],
        'tests/Screens' => ['resources/terminal/', 'tests/Screens/'],
        'tests/PageSwitches' => ['app/Http/Layouts/', 'app/Http/Pages/', 'tests/PageSwitches/'],
    ];

    /**
     * The tests that run only when asked for by name: those that call all there is in the journal, and the walk over an
     * extension, which only composer test:extension runs.
     */
    private const array ON_DEMAND = ['tests/Everything/', 'tests/Extension/'];

    /**
     * A file of a domain, with the folder of the domain and the path in it.
     */
    private const string DOMAIN_FILE = '#\A(?<domain>domain/(?:Core/)?\w+)/(?<path>.+)\z#';

    /**
     * @param  array<string, int>  $suites  how many files changed for each suite, by its folder
     * @param  list<string>  $tests  the test files outside those suites
     * @param  list<string>  $leftOut  the suites nothing changed for
     */
    private function __construct(public array $suites, public array $tests, public array $leftOut) {}

    /**
     * What the changed files have tested.
     *
     * @param  list<string>  $changedFiles
     * @param  list<string>  $reached  the test files the change reaches
     * @param  list<string>  $folders  the folders with tests there are
     * @return self
     */
    public static function of(array $changedFiles, array $reached, array $folders): self
    {
        $suites = [];

        foreach ($changedFiles as $file) {
            foreach (self::suitesOf($file) as $suite) {
                $suites[$suite] = ($suites[$suite] ?? 0) + 1;
            }
        }

        $suites = array_intersect_key($suites, array_flip($folders));

        ksort($suites);

        $names = array_keys($suites);
        $changedTests = array_filter($changedFiles, str_ends_with(?, 'Test.php'));

        $outside = array_filter(
            array_unique([...$changedTests, ...$reached]),
            static fn (string $file): bool => ! self::isIn($names, $file) && ! self::isAbout(self::ON_DEMAND, $file),
        );

        sort($outside);

        return new self($suites, $outside, array_values(array_diff($folders, $names)));
    }

    /**
     * Everything the run takes, for a configuration of PHPUnit.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        return [...array_keys($this->suites), ...$this->tests];
    }

    /**
     * What is tested and why, and what is left out, a line for each.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $lines = [];

        foreach ($this->suites as $folder => $count) {
            $lines[] = "  {$folder}: whole, {$count} changed files";
        }

        $count = count($this->tests);

        return [
            ...$lines,
            "  {$count} test files elsewhere: changed themselves, or within ".self::FARTHEST_REACH.' steps of the change',
            '  left out, nothing changed for them: '.implode(', ', $this->leftOut),
        ];
    }

    /**
     * The suites that are about the file.
     *
     * @param  string  $file
     * @return list<string>
     */
    private static function suitesOf(string $file): array
    {
        $suites = array_keys(array_filter(self::SUITES, self::isAbout(?, $file)));

        if (preg_match(self::DOMAIN_FILE, $file, $found) !== 1) {
            return $suites;
        }

        $name = basename($found['domain']);
        $isTerminal = str_starts_with($found['path'], 'resources/terminal/');
        $isPage = preg_match('#\Asrc/Http/(?:Pages|Layouts)/#', $found['path']) === 1;

        return [
            ...$suites,
            "{$found['domain']}/tests",
            "tests/{$name}",
            ...$isTerminal ? ['tests/Screens'] : [],
            ...$isPage ? ['tests/PageSwitches'] : [],
        ];
    }

    /**
     * Whether the path of the file starts as one of these.
     *
     * @param  list<string>  $starts
     * @param  string  $file
     * @return bool
     */
    private static function isAbout(array $starts, string $file): bool
    {
        return array_any($starts, static fn (string $start): bool => str_starts_with($file, $start));
    }

    /**
     * Whether the file stands in one of the folders.
     *
     * @param  list<string>  $folders
     * @param  string  $file
     * @return bool
     */
    private static function isIn(array $folders, string $file): bool
    {
        return array_any($folders, static fn (string $folder): bool => str_starts_with($file, "{$folder}/"));
    }
}
