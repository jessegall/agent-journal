<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/** @extends ArchitectureValidator<int> */
final readonly class RawNavigationScan extends ArchitectureValidator
{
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

    private const string SCRIPTS = '~<script\b[^>]*>(.*?)</script\s*>~is';

    private const string DIRECTIVES = <<<'PATTERN'
        ~
        <!--.*?-->(*SKIP)(*F) | <script\b[^>]*>.*?</script\s*>(*SKIP)(*F)
        | "(?:\\.|[^"\\])*"(*SKIP)(*F) | '(?:\\.|[^'\\])*'(*SKIP)(*F)
        | (?<=\s) (?:[@:]|v-on:|v-bind:|v-if\b|v-else-if\b|v-show\b)
            [\w.:[\]-]* \s*=\s* (?| "([^"]*)" | '([^']*)' )
        ~xis
        PATTERN;

    public function key(): string
    {
        return 'raw-browser-navigation';
    }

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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('browser writes and calls are reported but reads are allowed', ['tests/Fixtures/RawNavigation'], [])];
    }
}
