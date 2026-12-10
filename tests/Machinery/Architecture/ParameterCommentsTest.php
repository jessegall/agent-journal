<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ParameterCommentScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No comment stands inside a parameter list: what a parameter means is its @param line in the method's doc block
 * The judge reads no comment there, so this test does.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every PHP file of app and the domains.')]
final class ParameterCommentsTest extends TestCase
{
    public function test_no_parameter_list_holds_a_comment(): void
    {
        $this->assertNoResults($this->commentsUnder(base_path(), ['app', ...$this->domainSources(base_path())]));
    }

    public function test_a_comment_among_parameters_is_reported_and_a_divider_is_not(): void
    {
        $root = base_path('tests/Fixtures/ParameterComments');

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
}
