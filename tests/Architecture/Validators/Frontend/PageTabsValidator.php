<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Tabs that open pages of their own, drawn by a page or a component. A layout draws them, so every page with child pages
 * shows them the same way. Each finding is the file and the line of the tabs.
 *
 * @extends CodeValidator<string>
 */
final readonly class PageTabsValidator extends CodeValidator
{
    /**
     * The page tabs.
     */
    private const string PAGE_TABS = '/<Tabs\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*:has-panels="false"/s';

    /**
     * Where the layouts and their parts stand.
     */
    private const array LAYOUT_FOLDERS = [
        '/resources/js/layouts/',
        '/resources/js/components/layout/',
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'page-tabs:2';
    }

    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (array_any(self::LAYOUT_FOLDERS, static fn (string $folder): bool => str_contains($file->path, $folder))) {
            return [];
        }

        self::regexMatchAll(self::PAGE_TABS, $file->code, $tabs, PREG_OFFSET_CAPTURE);

        $findings = [];

        foreach ($tabs[0] as [, $offset]) {
            $line = substr_count(substr($file->code, 0, $offset), "\n") + 1;

            $findings[] = substr($file->path, strlen(base_path()) + 1).":{$line}";
        }

        return $findings;
    }

    #[Override]
    public function message(): string
    {
        return 'Show the child pages with PagePanelLayout from @layouts, as the chat and the script editor do.';
    }

    // ----------[ Tests ]----------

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
                        'tabs that open pages are found in a component, and tabs with their own panels are left',
                        [
                            'tests/Fixtures/PageTabs',
                        ],
                        [
                            'tests/Fixtures/PageTabs/NoteReader.vue:3',
                        ],
                    ),
                ];
            }
        };
    }
}
