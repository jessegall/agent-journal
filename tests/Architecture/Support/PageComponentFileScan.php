<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Const_;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The Vue files a page object renders: the page it names in its COMPONENT constant, and each component path it hands
 * on to draw a part of it, such as the component of a tab.
 *
 * @extends ArchitectureValidator<array{page: string, component: string, line: int}>
 */
final readonly class PageComponentFileScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'page-component-files-3';
    }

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
            $results[] = ['page' => $page, 'component' => $component, 'line' => $constant->getStartLine()];
        }

        $strings = NodeIndex::findInstanceOf($file->statements, String_::class);

        foreach (array_filter($strings, PageComponentLoadScan::isComponentPath(...)) as $path) {
            $component = PageComponentLoadScan::componentFileOf($file->path, $path->value);
            $results[] = ['page' => '', 'component' => $component, 'line' => $path->getStartLine()];
        }

        return $results;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('missing page and panel paths are reported', ['tests/Fixtures/PageComponentPaths'], [['page' => 'notes/Note', 'component' => 'tests/Fixtures/PageComponentPaths/resources/js/pages/notes/Note.vue', 'line' => 9], ['page' => '', 'component' => 'tests/Fixtures/PageComponentPaths/resources/js/panels/NotePanel.vue', 'line' => 14], ['page' => '', 'component' => 'tests/Fixtures/PageComponentPaths/resources/js/panels/HistoryPanel.vue', 'line' => 15]])];
    }
}
