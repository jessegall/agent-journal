<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PhpToken;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\FrontendFiles;
use Tests\Architecture\Support\FrontendTexts;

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

        foreach (new FrontendFiles($root)->paths(['js', 'ts', 'vue']) as $file) {
            if (str_contains($file, '.test.') || str_contains($file, '/generated/')) {
                continue;
            }

            $texts = [...FrontendTexts::inTemplate($file), ...FrontendTexts::inScript($file)];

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
            ...(glob($root.'/domain/*/src/Http/View') ?: []),
        ];

        foreach (DomainFiles::in(array_values(array_filter($folders, is_dir(...)))) as $file) {
            foreach (PhpToken::tokenize((string) file_get_contents($file)) as $token) {
                if ($token->is(T_CONSTANT_ENCAPSED_STRING) && preg_match(self::COMPUTER, $token->text) === 1) {
                    $findings[] = substr($file, strlen($root) + 1).':'.$token->line;
                }
            }
        }

        sort($findings);

        return $findings;
    }
}
