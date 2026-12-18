<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\StyleClassReader;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a template that draws a look a library part owns, such as the terminal's dark screen, by using the colour token
 * the part names with an `@look` line in its doc comment. Each fact is "owns<TAB>token<TAB>part" or
 * "uses<TAB>path:line<TAB>token".
 *
 * @extends CodeValidator<string>
 */
final readonly class LibraryLookValidator extends CodeValidator
{
    /**
     * The line of a part's doc comment that names the tokens of the look it owns.
     */
    private const string LOOK_LINE = '/@look\s+([a-z0-9\s-]+?)\s*$/m';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'library-look:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/StyleClassReader.php'),
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $component = basename($file->path, '.vue');
        $owned = $this->ownedTokensOf($file->code);
        $elements = VueTemplateReader::templateOf($file->code)?->withDescendants() ?? [];
        $facts = array_map(static fn (string $token): string => "owns\t{$token}\t{$component}", $owned);

        foreach ($elements as $element) {
            foreach (self::tokensOf($element) as $token) {
                $facts[] = "uses\t{$path}:{$element->line}\t{$token}\t{$component}";
            }
        }

        return $facts;
    }

    /**
     * Each use of an owned token outside the parts that own it, with the parts to draw it with.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $owners = [];
        $uses = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $fields = explode("\t", $fact);

            if ($fields[0] === 'owns') {
                $owners[$fields[1]][] = $fields[2];
            } else {
                $uses[] = $fields;
            }
        }

        $findings = [];

        foreach ($uses as [, $location, $token, $component]) {
            $components = $owners[$token] ?? [];

            if ($components !== [] && ! in_array($component, $components, true)) {
                $findings[] = "{$location} {$token}: draw it with ".implode(' or ', array_unique($components));
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A look a library part owns is drawn only by that part: use the part named on each line, and give it a '
            .'prop or slot for what differs.';
    }

    /**
     * The tokens the part's doc comment says it owns.
     *
     * @param  string  $code
     * @return list<string>
     */
    private function ownedTokensOf(string $code): array
    {
        self::regexMatchAll(self::LOOK_LINE, $code, $lines);

        $tokens = self::regexSplit('/\s+/', implode(' ', $lines[1] ?? []), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique($tokens));
    }

    /**
     * The element's colour tokens without their conditions or opacity, such as bg-term for hover:bg-term/50.
     *
     * @param  VueElement  $element
     * @return list<string>
     */
    private static function tokensOf(VueElement $element): array
    {
        $tokens = array_map(self::tokenOf(...), StyleClassReader::classesOf($element));

        return array_values(array_unique($tokens));
    }

    /**
     * The class without its conditions and opacity.
     */
    private static function tokenOf(string $class): string
    {
        $components = explode(':', $class);

        return explode('/', end($components))[0];
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                    new FixtureCase(
                        'a hand-drawn terminal screen is found, the part that owns the look draws it freely',
                        [
                            'tests/Fixtures/LibraryLook/TerminalScreen.vue',
                            'tests/Fixtures/LibraryLook/LogPanel.vue',
                        ],
                        [
                            'tests/Fixtures/LibraryLook/LogPanel.vue:3 bg-term: draw it with TerminalScreen',
                            'tests/Fixtures/LibraryLook/LogPanel.vue:4 bg-term: draw it with TerminalScreen',
                        ],
                    ),
                ];
            }
        };
    }
}
