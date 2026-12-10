<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PagePollValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Architecture\TestCase;

final class NoPagePollsTest extends TestCase
{
    public function test_browser_pages_do_not_poll_for_server_data(): void
    {
        $root = base_path();
        $folders = [$root.'/resources/js', ...DomainFileReader::pathsMatching($root.'/domain/*/resources/js')];

        $this->assertNoResults($this->findingsIn($root, $folders));
    }

    public function test_polls_and_timed_page_reads_are_found_in_core_and_domains(): void
    {
        $root = base_path('tests/Fixtures/PagePolls');

        $this->assertSame(
            [
                'domain/Notes/resources/js/Notes.vue:3',
                'domain/Notes/resources/js/Notes.vue:7',
                'resources/js/Refresh.ts:1',
                'resources/js/Refresh.ts:10',
                'resources/js/Refresh.ts:5',
            ],
            $this->findingsIn($root, [$root]),
        );
    }

    /**
     * Each poll under the folders as "file:line", the file read from the root.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function findingsIn(string $root, array $folders): array
    {
        $findings = [];

        foreach (ArchitectureTester::findingsByFile(PagePollValidator::class, $folders) as $path => $lines) {
            foreach ($lines as $line) {
                $findings[] = substr($path, strlen($root) + 1).":{$line}";
            }
        }

        sort($findings);

        return $findings;
    }
}
