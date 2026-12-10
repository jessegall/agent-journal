<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PageTextValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Architecture\TestCase;

/**
 * A layout and a page drawn on the list page layout take every text they show from the page object the server sends:
 * the frontend writes no wording of its own there (Pages are configured by the backend).
 */
final class PageTextsTest extends TestCase
{
    public function test_a_layout_or_list_page_that_writes_its_words_is_caught_and_partials_are_not(): void
    {
        $root = base_path('tests/Fixtures/PageTexts');
        $faults = $this->faultsIn($root, [$root]);

        $actual = array_map(fn (string $fault) => strtok($fault, ' '), $faults);
        $this->assertSame(
            [
                'domain/Notes/resources/js/pages/notes/Index.vue:7',
                'resources/js/layouts/CardLayout.vue:2',
            ],
            $actual,
        );
    }

    public function test_no_layout_or_list_page_of_the_project_writes_its_words(): void
    {
        $root = base_path();
        $folders = [$root.'/resources/js', ...DomainFileReader::pathsMatching($root.'/domain/*/resources/js')];

        $this->assertSame([], $this->faultsIn($root, $folders));
    }

    /**
     * Every text a judged file under the folders writes, as "file:line writes "text"", the file read from the root.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(string $root, array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsByFile(PageTextValidator::class, $folders) as $path => $found) {
            foreach ($found as $fault) {
                [$line, $text] = explode("\t", $fault, 2);
                $faults[] = substr($path, strlen($root) + 1).":{$line} {$text}";
            }
        }

        sort($faults);

        return $faults;
    }
}
