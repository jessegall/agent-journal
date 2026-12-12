<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Pages\PageObject;
use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines where a page object overrides toResponse, which rebuilds the response JournalController::renderPage
 * makes.
 *
 * @implements FileScan<int>
 */
final readonly class PageResponseOverrideScan implements FileScan
{
    #[Override]
    public function key(): string
    {
        return 'page-response-override-2';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $pages = array_filter($classes, $this->isPage(...));
        $overrides = array_filter(array_map($this->overrideOf(...), $pages));

        return array_values(array_map($this->lineOf(...), $overrides));
    }

    private function isPage(Class_ $class): bool
    {
        return $class->extends !== null && ParsedFile::matchesType($class->extends->toString(), PageObject::class);
    }

    private function overrideOf(Class_ $class): ClassMethod|null
    {
        return $class->getMethod('toResponse');
    }

    private function lineOf(ClassMethod $method): int
    {
        return $method->getStartLine();
    }
}
