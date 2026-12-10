<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Http\Pages\PageObject;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every abstract page object is a layout: its name ends in Layout and it lives in a Layouts folder; only the root
 * PageObject does not. Each fault is "line<TAB>class is not ...".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PageLayoutNameValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'page-layout-names:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name === null || ! $class->isAbstract() || ! ParsedFile::extendsType($name, PageObject::class)) {
                continue;
            }

            if (! str_ends_with($name, 'Layout')) {
                $faults[] = $class->getStartLine()."\t{$name} is not named a layout";
            }

            if (! str_contains($name, '\\Layouts\\')) {
                $faults[] = $class->getStartLine()."\t{$name} is not in a Layouts folder";
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Name each abstract page object for its layout and keep it in a Layouts folder.';
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('an abstract page object not named or placed as a layout is found', ['tests/Fixtures/PageLayoutNames'], ['12	Tests\Fixtures\PageLayoutNames\DemoBasePage is not named a layout', '12	Tests\Fixtures\PageLayoutNames\DemoBasePage is not in a Layouts folder', '12	Tests\Fixtures\PageLayoutNames\MisplacedPageLayout is not in a Layouts folder'])];
    }
}
