<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\FrontendFileList;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/** @extends CodeValidator<int> */
final readonly class RawNavigationScan extends CodeValidator
{
    /**
     * The navigation.
     */
    private const string NAVIGATION = <<<'PATTERN'
        ~
        (?(DEFINE)
            (?<scope> (?:window|document|globalThis|self) )
            (?<dot> \s*\??\.\s* )
            (?<location> (?:(?&scope)(?&dot))? location\b | (?&scope)\s*\[\s*['"]location['"]\s*\] )
            (?<history> (?:(?&scope)(?&dot))? history\b | (?&scope)\s*\[\s*['"]history['"]\s*\] )
            (?<operation> reload|assign|replace )
            (?<mutation> pushState|replaceState )
            (?<property> href|hash|pathname|search|host|hostname|port|protocol )
            (?<invoke> \s*(?:\?\.\s*)?\( )
            (?<set> \s*(?:\?\?|&&|\|\||[-+*/%])? = (?![=>]) )
        )
        (?://[^\n]* | /\*.*?\*/ | "(?:\\.|[^"\\])*" | '(?:\\.|[^'\\])*' | \x60(?:\\.|[^\x60\\])*\x60)
            (*SKIP)(*F)
        | \b(?:const|let|var)\s+location\b\s*(?::[^=;\n]+)?= (*SKIP)(*F)
        | (?<![\w$.\]]) (?:
            (?&location) (?:
                (?:(?&dot)(?&operation)\b|\s*\[\s*['"](?&operation)['"]\s*\]) (?&invoke)
                | (?:(?&dot)(?&property)\b|\s*\[\s*['"](?&property)['"]\s*\])? (?&set)
            )
            | (?&history) (?:(?&dot)(?&mutation)\b|\s*\[\s*['"](?&mutation)['"]\s*\]) (?&invoke)
        )
        ~sx
        PATTERN;

    /**
     * The scripts.
     */
    private const string SCRIPTS = '~<script\b[^>]*>(.*?)</script\s*>~is';

    /**
     * The directives.
     */
    private const string DIRECTIVES = <<<'PATTERN'
        ~
        <!--.*?-->(*SKIP)(*F) | <script\b[^>]*>.*?</script\s*>(*SKIP)(*F)
        | "(?:\\.|[^"\\])*"(*SKIP)(*F) | '(?:\\.|[^'\\])*'(*SKIP)(*F)
        | (?<=\s) (?:[@:]|v-on:|v-bind:|v-if\b|v-else-if\b|v-show\b)
            [\w.:[\]-]* \s*=\s* (?| "([^"]*)" | '([^']*)' )
        ~xis
        PATTERN;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'raw-browser-navigation';
    }

    /**
     * The script files of the frontend.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return iterator_to_array(new FrontendFileList(base_path())->paths(['js', 'ts', 'vue']), false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, '.vue')) {
            return $this->linesIn($file->code, 1);
        }

        $scripts = $this->linesInMatches(self::SCRIPTS, $file->code);
        $directives = $this->linesInMatches(self::DIRECTIVES, $file->code);
        $lines = array_merge($scripts, $directives);

        sort($lines);

        return $lines;
    }

    /**
     * @param  string  $pattern
     * @param  string  $source
     * @return list<int>
     */
    private function linesInMatches(string $pattern, string $source): array
    {
        self::regexMatchAll($pattern, $source, $matches, PREG_OFFSET_CAPTURE);

        $lines = [];

        foreach ($matches[1] as [$code, $offset]) {
            $firstLine = 1 + substr_count($source, "\n", 0, $offset);

            array_push($lines, ...$this->linesIn($code, $firstLine));
        }

        return $lines;
    }

    /**
     * @param  string  $code
     * @param  int  $firstLine
     * @return list<int>
     */
    private function linesIn(string $code, int $firstLine): array
    {
        self::regexMatchAll(self::NAVIGATION, $code, $matches, PREG_OFFSET_CAPTURE);

        $lines = [];

        foreach ($matches[0] as [, $offset]) {
            $lines[] = $firstLine + substr_count($code, "\n", 0, $offset);
        }

        return $lines;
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
                return [
                    new FixtureCase('browser writes and calls are reported but reads are allowed', ['tests/Fixtures/RawNavigation'], []),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It scans frontend sources in the core and its domains.')]
            public function test_pages_navigate_and_reload_through_inertia(): void
            {
                $files = new FrontendFileList(base_path());
                $paths = $files->paths(['js', 'ts', 'vue']);
                $sources = [];

                foreach ($paths as $path) {
                    if ($this->isApplicationSource($path)) {
                        $sources[] = $path;
                    }
                }

                $findings = $this->findingsIn($sources);

                $this->assertNoResults($findings);
            }

            public function test_browser_writes_and_calls_are_reported_but_reads_are_allowed(): void
            {
                $fixture = 'tests/Fixtures/RawNavigation';
                $script = "{$fixture}/Visit.ts";
                $component = "{$fixture}/Visit.vue";

                $paths = [base_path($script), base_path($component)];

                $findings = $this->findingsIn($paths);

                $this->assertSame(
                    [
                        "{$script}:8",
                        "{$script}:9",
                        "{$script}:10",
                        "{$script}:11",
                        "{$script}:12",
                        "{$script}:13",
                        "{$script}:14",
                        "{$script}:15",
                        "{$component}:3",
                        "{$component}:7",
                    ],
                    self::locationsOf($findings),
                );
            }

            /**
             * @param  string  $path
             * @return bool
             */
            private function isApplicationSource(string $path): bool
            {
                return ! str_contains($path, '/resources/js/framework/')
                    && ! str_ends_with($path, '/resources/js/shared/externalSite.ts')
                    && ! str_contains($path, '/resources/js/generated/')
                    && ! str_ends_with($path, '.test.ts')
                    && ! str_ends_with($path, '.test.js');
            }

            /**
             * @param  list<string>  $paths
             * @return list<string>
             */
            private function findingsIn(array $paths): array
            {
                $findings = [];
                $prefix = base_path().'/';
                $linesByFile = CodeValidatorRegistry::findingsByFile(RawNavigationScan::class, $paths);

                foreach ($linesByFile as $source => $lines) {
                    $path = str_replace($prefix, '', $source);

                    foreach ($lines as $line) {
                        $findings[] = "{$path}:{$line} Use an Inertia link, visit or partial reload.";
                    }
                }

                return $findings;
            }
        };
    }
}
