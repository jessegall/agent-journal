<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Const_;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The Vue files a page object renders: the page it names in its COMPONENT constant, and each component path it hands
 * on to draw a part of it, such as the component of a tab.
 *
 * @extends CodeValidator<array{page: string, component: string, line: int}>
 */
final readonly class PageComponentFileScan extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'page-component-files-5';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/Pages/') && ! str_contains($file->path, '/Http/Layouts/')) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Const_::class) as $constant) {
            if ($constant->name->toString() !== 'COMPONENT' || ! $constant->value instanceof String_) {
                continue;
            }

            $page = $constant->value->value;
            $component = PageComponentLoadScan::componentFileOf($file->path, "pages/{$page}");

            $results[] = [
                'page' => $page,
                'component' => $component,
                'line' => $constant->getStartLine(),
            ];
        }

        $strings = NodeIndex::findInstanceOf($file->statements, String_::class);

        foreach (array_filter($strings, PageComponentLoadScan::isComponentPath(...)) as $path) {
            $component = PageComponentLoadScan::componentFileOf($file->path, $path->value);

            $results[] = [
                'page' => '',
                'component' => $component,
                'line' => $path->getStartLine(),
            ];
        }

        return $results;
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
                    new FixtureCase('missing page and panel paths are reported', ['tests/Fixtures/PageComponentPaths'], [
                        [
                            'page' => 'notes/Note',
                            'component' => 'tests/Fixtures/PageComponentPaths/resources/js/pages/notes/Note.vue',
                            'line' => 9,
                        ],
                        [
                            'page' => '',
                            'component' => 'tests/Fixtures/PageComponentPaths/resources/js/panels/NotePanel.vue',
                            'line' => 14,
                        ],
                        [
                            'page' => '',
                            'component' => 'tests/Fixtures/PageComponentPaths/resources/js/panels/HistoryPanel.vue',
                            'line' => 15,
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 20, reason: 'It scans the page files of the app and its domains.')]
            public function test_every_component_named_by_a_page_exists(): void
            {
                $folders = [
                    app_path('Http/Pages'),
                    app_path('Http/Layouts'),
                    ...DomainFileReader::domainCode(),
                ];

                $faults = $this->missingComponentsIn($folders);

                $this->assertNoResults($faults);
            }

            public function test_missing_page_and_panel_paths_are_reported(): void
            {
                $fixture = 'tests/Fixtures/PageComponentPaths';
                $folders = [base_path($fixture)];
                $faults = $this->missingComponentsIn($folders);
                $locations = self::locationsOf($faults);

                $this->assertSame([
                    "{$fixture}/Http/Pages/NotePage.php:9",
                    "{$fixture}/Http/Pages/NotePage.php:15",
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function missingComponentsIn(array $folders): array
            {
                $faults = [];
                $prefix = base_path().'/';
                $componentsByFile = CodeValidatorRegistry::findingsInFolders(PageComponentFileScan::class, $folders);

                foreach ($componentsByFile as $path => $components) {
                    $pageFile = str_replace($prefix, '', $path);

                    foreach ($components as $component) {
                        if (is_file($component['component'])) {
                            continue;
                        }

                        $componentFile = str_replace($prefix, '', $component['component']);

                        $faults[] = "{$pageFile}:{$component['line']} names a missing Vue file at {$componentFile}";
                    }
                }

                return $faults;
            }
        };
    }
}
