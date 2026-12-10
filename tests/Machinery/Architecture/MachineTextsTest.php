<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\FrontendFileList;
use Tests\Architecture\Support\FrontendTextScan;
use Tests\Architecture\Support\StringLiteralScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Architecture\TestCase;

final class MachineTextsTest extends TestCase
{
    private const string COMPUTER = '/\bcomputers?\b/i';

    public function test_screen_texts_call_a_machine_a_machine(): void
    {
        $this->assertNoResults($this->findings(base_path()));
    }

    public function test_browser_labels_and_server_page_texts_are_read(): void
    {
        $this->assertSame(
            ['app/Http/View/Link.php:3', 'resources/js/Link.vue:2', 'resources/js/options.ts:1'],
            $this->findings(base_path('tests/Fixtures/MachineTexts')),
        );
    }

    /** @return list<string> */
    private function findings(string $root): array
    {
        $findings = [];

        foreach (new FrontendFileList($root)->paths(['js', 'ts', 'vue']) as $file) {
            if (str_contains($file, '.test.') || str_contains($file, '/generated/')) {
                continue;
            }

            $texts = [...FrontendTextScan::inTemplate($file), ...FrontendTextScan::inScript($file)];

            foreach ($texts as $text) {
                if (preg_match(self::COMPUTER, $text->text) === 1) {
                    $findings[] = substr($text->file, strlen($root) + 1).':'.$text->line;
                }
            }
        }

        $folders = [
            $root.'/app/Drivers',
            $root.'/app/Http/View',
            $root.'/app/Http/Pages',
            ...(DomainFileReader::pathsMatching($root.'/domain/*/src/Http/View')),
        ];

        $files = DomainFileReader::in(array_values(array_filter($folders, is_dir(...))));

        foreach (ArchitectureTester::findingsByFile(StringLiteralScan::class, $files) as $file => $literals) {
            foreach ($literals as $literal) {
                if (preg_match(self::COMPUTER, $literal['text']) === 1) {
                    $findings[] = substr($file, strlen($root) + 1).':'.$literal['line'];
                }
            }
        }

        sort($findings);

        return $findings;
    }
}
