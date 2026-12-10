<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The lines of a file where a comment stands inside a method's parameter list, by line number; a parameter's meaning
 * belongs in the method's doc block, and only the divider of a constructor's section is allowed there.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class ParameterCommentScan extends ArchitectureValidator
{
    private const string LIST_START = '/function\s+\w+\(\s*$/';

    private const string LIST_END = '/^\s*\)/';

    private const string COMMENT = '/^\s*(\/\/|\/\*|#(?!\[))/';

    private const string DIVIDER = '----------[';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'parameter-comments-1';
    }

    public function collect(ParsedFile $file): array
    {
        $lines = explode("\n", $file->code);
        $isInList = false;
        $found = [];

        foreach ($lines as $index => $line) {
            if (self::regexMatch(self::LIST_START, $line) === 1) {
                $isInList = true;

                continue;
            }

            if ($isInList && self::regexMatch(self::LIST_END, $line) === 1) {
                $isInList = false;
            }

            if ($isInList && $this->isComment($line)) {
                $found[] = $index + 1;
            }
        }

        return $found;
    }

    private function isComment(string $line): bool
    {
        $isComment = self::regexMatch(self::COMMENT, $line) === 1;

        return $isComment && ! str_contains($line, self::DIVIDER);
    }

    // ----------[ Tests ]----------

    /**
     * No comment stands inside a parameter list: what a parameter means is its @param line in the method's doc block
     * The judge reads no comment there, so this test does.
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
                return [new FixtureCase('a comment among parameters is reported and a divider is not', ['tests/Deprecated/Fixtures/ParameterComments'], [16])];
            }

            public function test_no_parameter_list_holds_a_comment(): void
            {
                $this->assertNoResults($this->commentsUnder(base_path(), ['app', ...$this->domainSources(base_path())]));
            }

            public function test_a_comment_among_parameters_is_reported_and_a_divider_is_not(): void
            {
                $root = base_path('tests/Deprecated/Fixtures/ParameterComments');

                $this->assertSame(['ParameterNote.php:16'], $this->commentsUnder($root, ['.']));
            }

            /**
             * Each comment inside a parameter list under the folders, as "file:line" from the root.
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function commentsUnder(string $root, array $folders): array
            {
                $paths = array_map(fn (string $folder) => "{$root}/{$folder}", $folders);
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ParameterCommentScan::class, $paths) as $path => $lines) {
                    $relative = ltrim(substr($path, strlen($root)), './');

                    foreach ($lines as $line) {
                        $found[] = "{$relative}:{$line}";
                    }
                }

                sort($found);

                return $found;
            }

            /**
             * @return list<string>
             */
            private function domainSources(string $root): array
            {
                $folders = DomainFileReader::foldersMatching("{$root}/domain/*/src");

                return array_map(fn (string $folder) => substr($folder, strlen($root) + 1), $folders);
            }
        };
    }
}
