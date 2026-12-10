<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpToken;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every single-quoted or plain double-quoted string a PHP file writes, with its line; comments are no strings.
 *
 * @extends ArchitectureValidator<array{line: int, text: string}>
 */
final readonly class StringLiteralScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'string-literals-1';
    }

    public function collect(ParsedFile $file): array
    {
        $strings = array_filter(PhpToken::tokenize($file->code), self::isStringLiteral(...));

        return array_values(array_map(self::literalOf(...), $strings));
    }

    private static function isStringLiteral(PhpToken $token): bool
    {
        return $token->is(T_CONSTANT_ENCAPSED_STRING);
    }

    /**
     * @return array{line: int, text: string}
     */
    private static function literalOf(PhpToken $token): array
    {
        return ['line' => $token->line, 'text' => $token->text];
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('browser labels and server page texts are read', ['tests/Deprecated/Fixtures/MachineTexts'], [['line' => 3, 'text' => '\'Open on another computer\'']])];
            }

            private const string COMPUTER = '/\bcomputers?\b/i';

            public function test_screen_texts_call_a_machine_a_machine(): void
            {
                $this->assertNoResults($this->findings(base_path()));
            }

            public function test_browser_labels_and_server_page_texts_are_read(): void
            {
                $this->assertSame(
                    ['app/Http/View/Link.php:3', 'resources/js/Link.vue:2', 'resources/js/options.ts:1'],
                    $this->findings(base_path('tests/Deprecated/Fixtures/MachineTexts')),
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
        };
    }
}
