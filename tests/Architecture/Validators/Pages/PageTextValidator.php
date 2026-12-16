<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The texts a layout, or a page drawn on the list page layout, writes itself instead of taking them from the page
 * object the server sends: the static text of its template, its label-like attributes and the strings its script
 * gives to label-like keys. A partial is a component and keeps its texts. Each fault is "line<TAB>writes "text"".
 *
 * @extends CodeValidator<string>
 */
final readonly class PageTextValidator extends CodeValidator
{
    /**
     * The list page layout.
     */
    private const string LIST_PAGE_LAYOUT = '<ListPageLayout';

    /**
     * The attributes and script keys whose value a user reads.
     */
    private const string LABEL_KEYS = 'title|label|placeholder|aria-label|alt|description|heading|hint|aside|message|summary|empty-text|confirm-label|text|send-label|confirmation|guided-way';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-texts:1';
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
        if (! self::isJudged($file)) {
            return [];
        }

        return array_map(fn (array $text) => "{$text[1]}\twrites \"{$text[0]}\"", [
            ...self::inTemplate($file->code),
            ...self::inScript($file->code),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Take every text of a layout or list page from the page object the server sends.';
    }

    /**
     * The layouts, and the pages drawn on the list page layout; a page's partials are components and keep their texts.
     */
    private static function isJudged(ParsedFile $file): bool
    {
        $path = $file->path;
        $isLayout = str_contains($path, '/resources/js/layouts/');
        $isTopbar = self::regexMatch('~/components/shell/(AppTopbar|TopbarSearch)\.vue$~', $path) === 1;
        $isPage = str_contains($path, '/pages/') && ! str_contains($path, '/partials/');
        $usesListPageLayout = str_contains($file->code, self::LIST_PAGE_LAYOUT);
        $usesReaderPage = str_contains($file->code, '<Reader :page=');

        return $isLayout || $isTopbar || ($isPage && ($usesListPageLayout || $usesReaderPage));
    }

    /**
     * The static text between a template's tags and the static values of its label-like attributes, each with its line.
     *
     * @param  string  $source
     * @return list<array{string, int}>
     */
    private static function inTemplate(string $source): array
    {
        if (self::regexMatch('/<template>(.*)<\/template>/s', $source, $template, PREG_OFFSET_CAPTURE) !== 1) {
            return [];
        }

        [$markup, $offset] = $template[1];
        $texts = [];

        self::regexMatchAll('/>([^<>]+)</', $markup, $between, PREG_OFFSET_CAPTURE);

        foreach ($between[1] as [$text, $at]) {
            $texts[] = self::textAt($text, $source, $offset + $at);
        }

        $attributePattern = '/\s:?(?:'.self::LABEL_KEYS.')="(?:\'([^\'"]+)\'|([^"{}]+))"/';

        self::regexMatchAll($attributePattern, $markup, $attributes, PREG_OFFSET_CAPTURE);

        foreach ($attributes[0] as $index => [, $at]) {
            $quoted = $attributes[1][$index][0];
            $value = $quoted !== '' ? $quoted : $attributes[2][$index][0];
            $isBound = str_starts_with(ltrim($attributes[0][$index][0]), ':');

            $texts[] = $isBound && $quoted === '' ? null : self::textAt($value, $source, $offset + $at);
        }

        return array_values(array_filter($texts));
    }

    /**
     * A string a script gives to a label-like key, such as { title: 'Rename' }, with its line.
     *
     * @param  string  $source
     * @return list<array{string, int}>
     */
    private static function inScript(string $source): array
    {
        $hasScriptTag = self::regexMatch('/<script[^>]*>(.*?)<\/script>/s', $source, $match, PREG_OFFSET_CAPTURE) === 1;

        [$code, $offset] = $hasScriptTag ? $match[1] : [
            $source,
            0,
        ];

        $keys = str_replace('-', '', self::LABEL_KEYS);

        self::regexMatchAll('/\b(?:'.$keys.')\s*:\s*([\'"`])((?:(?!\1).)+)\1/', $code, $found, PREG_OFFSET_CAPTURE);

        $texts = [];

        foreach ($found[2] as [$text, $at]) {
            $texts[] = self::textAt($text, $source, $offset + $at);
        }

        return array_values(array_filter($texts));
    }

    /**
     * Whether the text holds words a user reads, not only an expression, a code name or a single character.
     */
    private static function isReadable(string $text): bool
    {
        $words = trim(self::regexReplace('/\{\{.*?\}\}/s', '', $text));

        if (self::regexMatch('/\p{L}{2,}/u', $words) !== 1) {
            return false;
        }

        return str_contains($words, ' ') || self::regexMatch('/[._\/:()=]|^[a-z]+[A-Z]|^[a-z]+-[a-z-]+$/', $words) !== 1;
    }

    /**
     * @param  string  $text
     * @param  string  $source
     * @param  int  $offset
     * @return array{string, int}|null
     */
    private static function textAt(string $text, string $source, int $offset): array|null
    {
        $leading = strlen($text) - strlen(ltrim($text));
        $line = substr_count(substr($source, 0, $offset + $leading), "\n") + 1;

        if (self::isReadable($text)) {
            return [
                trim(self::regexReplace('/\s+/', ' ', $text)),
                $line,
            ];
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * A layout and a page drawn on the list page layout take every text they show from the page object the server sends:
     * the frontend writes no wording of its own there (Pages are configured by the backend).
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
                    new FixtureCase('a layout or list page that writes its words is caught and partials are not', ['tests/Fixtures/PageTexts'], [
                        '7	writes "Nothing chosen yet"',
                        '2	writes "Every card"',
                    ]),
                ];
            }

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

                $folders = [
                    $root.'/resources/js',
                    ...DomainFileReader::pathsMatching($root.'/domain/*/resources/js'),
                ];

                $this->assertSame([], $this->faultsIn($root, $folders));
            }

            /**
             * Every text a judged file under the folders writes, as "file:line writes "text"", the file read from the root.
             *
             * @param  string  $root
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(string $root, array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsByFile(PageTextValidator::class, $folders) as $path => $found) {
                    foreach ($found as $fault) {
                        [$line, $text] = explode("\t", $fault, 2);

                        $faults[] = substr($path, strlen($root) + 1).":{$line} {$text}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
