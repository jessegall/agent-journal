<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Const_;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The Vue files a page object renders: the page it names in its COMPONENT constant, and each component path it hands
 * on to draw a part of it, such as the component of a tab.
 *
 * @implements FileScan<array{page: string, component: string}>
 */
final readonly class PageComponentFiles implements FileScan
{
    public function key(): string
    {
        return 'page-component-files-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/Pages/') && ! str_contains($file->path, '/Http/Layouts/')) {
            return [];
        }

        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Const_::class) as $constant) {
            if ($constant->name->toString() === 'COMPONENT' && $constant->value instanceof String_) {
                $results[] = ['page' => $constant->value->value, 'component' => ''];
            }
        }

        $strings = $finder->findInstanceOf($file->statements, String_::class);

        foreach (array_filter($strings, PageComponentLoadScan::isComponentPath(...)) as $path) {
            $results[] = ['page' => '', 'component' => PageComponentLoadScan::componentFileOf($file->path, $path->value)];
        }

        return $results;
    }
}
