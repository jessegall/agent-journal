<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Deprecated\Http\Pages\PageObject;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\PageLayoutNames\DemoBasePage;
use Tests\Fixtures\PageLayoutNames\MisplacedPageLayout;

/**
 * Every abstract page object is a layout: its name ends in Layout and it lives in a Layouts folder; only the root
 * PageObject does not. Each fault is "line<TAB>class is not ...".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PageLayoutNameValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Every abstract page object is a layout: its name ends in Layout and it lives in a Layouts folder (app/Http/Layouts, a
     * domain's src/Http/Layouts); only the root PageObject does not.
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
                return [new FixtureCase('an abstract page object not named or placed as a layout is found', ['tests/Deprecated/Fixtures/PageLayoutNames'], ['12	Tests\Fixtures\PageLayoutNames\DemoBasePage is not named a layout', '12	Tests\Fixtures\PageLayoutNames\DemoBasePage is not in a Layouts folder', '12	Tests\Fixtures\PageLayoutNames\MisplacedPageLayout is not in a Layouts folder'])];
            }

            public function test_an_abstract_page_object_not_named_or_placed_as_a_layout_is_found(): void
            {
                $expected = [
                    $this->misplacedFault(DemoBasePage::class),
                    $this->misnamedFault(DemoBasePage::class),
                    $this->misplacedFault(MisplacedPageLayout::class),
                ];
                $findings = self::validatorFindings(PageLayoutNameValidator::class, ['tests/Deprecated/Fixtures/PageLayoutNames']);
                $actual = $this->textsOf($findings);
                $this->assertSame(
                    $expected,
                    $actual,
                );
            }

            public function test_every_abstract_page_object_is_a_named_and_placed_layout(): void
            {
                $actual = ArchitectureTester::findingsOf(PageLayoutNameValidator::class);
                $this->assertSame(
                    [],
                    $actual,
                );
            }

            /**
             * The faults' texts without their lines, in order.
             *
             * @param  array<string, list<mixed>>  $findings
             * @return list<string>
             */
            private function textsOf(array $findings): array
            {
                $faults = array_merge([], ...array_values($findings));
                $texts = array_map(fn (string $fault) => explode("\t", $fault)[1], $faults);
                sort($texts);

                return $texts;
            }

            private function misnamedFault(string $page): string
            {
                return "{$page} is not named a layout";
            }

            private function misplacedFault(string $page): string
            {
                return "{$page} is not in a Layouts folder";
            }
        };
    }
}
