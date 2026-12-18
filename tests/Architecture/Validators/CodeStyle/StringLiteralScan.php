<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpToken;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\FrontendFileList;
use Tests\Architecture\Support\FrontendTextScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every single-quoted or plain double-quoted string a PHP file writes, with its line; comments are no strings.
 *
 * @extends CodeValidator<array{line: int, text: string}>
 */
final readonly class StringLiteralScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'string-literals-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $strings = array_filter(PhpToken::tokenize($file->code), self::isStringLiteral(...));

        return array_values(array_map(self::literalOf(...), $strings));
    }

    /**
     * @param  PhpToken  $token
     * @return bool
     */
    private static function isStringLiteral(PhpToken $token): bool
    {
        return $token->is(T_CONSTANT_ENCAPSED_STRING);
    }

    /**
     * @param  PhpToken  $token
     * @return array{line: int, text: string}
     */
    private static function literalOf(PhpToken $token): array
    {
        return [
            'line' => $token->line,
            'text' => $token->text,
        ];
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
                    new FixtureCase('browser labels and server page texts are read', ['tests/Fixtures/MachineTexts'], [[
                        'line' => 3,
                        'text' => '\'Open on another computer\'',
                    ]]),
                ];
            }

            /**
             * The word for a machine.
             */
            private const string COMPUTER = '/\bcomputers?\b/i';

            public function test_screen_texts_call_a_machine_a_machine(): void
            {
                $this->assertNoResults($this->findings(base_path()));
            }

            public function test_browser_labels_and_server_page_texts_are_read(): void
            {
                $this->assertSame(
                    [
                        'app/Http/View/Link.php:3',
                        'resources/js/Link.vue:2',
                        'resources/js/options.ts:1',
                    ],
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

                    $texts = [
                        ...FrontendTextScan::inTemplate($file),
                        ...FrontendTextScan::inScript($file),
                    ];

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

                foreach (CodeValidatorRegistry::findingsByFile(StringLiteralScan::class, $files) as $file => $literals) {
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
