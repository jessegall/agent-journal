<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\FrontendFileList;

final class ListPageLayoutTest extends TestCase
{
    public function test_a_list_page_cannot_supply_its_list_or_header(): void
    {
        $this->assertSame(
            ['domain/Notes/resources/js/pages/notes/Index.vue'],
            $this->overrides(dirname(__DIR__).'/Fixtures/ListPageLayout'),
        );
    }

    public function test_project_list_pages_let_the_layout_draw_the_header_and_list(): void
    {
        $this->assertSame([], $this->overrides(dirname(__DIR__, 2)));
    }

    /** @return list<string> */
    private function overrides(string $root): array
    {
        $files = [];

        foreach (new FrontendFileList($root)->paths(['vue']) as $path) {
            if (! str_contains($path, '/pages/') || str_contains($path, '/partials/')) {
                continue;
            }

            $source = (string) file_get_contents($path);

            if (
                str_contains($source, '<ListPageLayout')
                && preg_match('~<(?:ListReaderLayout|PageHeader|HeaderActions)\b|\s#(?:top|list|empty)\b~', $source) === 1
            ) {
                $files[] = substr($path, strlen($root) + 1);
            }
        }

        return $files;
    }
}
