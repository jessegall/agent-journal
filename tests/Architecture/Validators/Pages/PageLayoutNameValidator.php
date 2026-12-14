<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Pages\PageObject;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\PageLayoutNames\DemoBasePage;
use Tests\Fixtures\PageLayoutNames\MisplacedPageLayout;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every abstract page object is a layout: its name ends in Layout and it lives in a Layouts folder; only the root
 * PageObject does not. Each fault is "line<TAB>class is not ...".
 *
 * @extends CodeValidator<string>
 */
final readonly class PageLayoutNameValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'page-layout-names:2';
    }

    #[Override]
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

    #[Override]
    public function message(): string
    {
        return 'Name each abstract page object for its layout and keep it in a Layouts folder.';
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
                    new FixtureCase('an abstract page object not named or placed as a layout is found', ['tests/Fixtures/PageLayoutNames'], [
                        '12	Tests\Fixtures\PageLayoutNames\DemoBasePage is not named a layout',
                        '12	Tests\Fixtures\PageLayoutNames\DemoBasePage is not in a Layouts folder',
                        '12	Tests\Fixtures\PageLayoutNames\MisplacedPageLayout is not in a Layouts folder',
                    ]),
                ];
            }

            public function test_an_abstract_page_object_not_named_or_placed_as_a_layout_is_found(): void
            {
                $expected = [
                    $this->misplacedFault(DemoBasePage::class),
                    $this->misnamedFault(DemoBasePage::class),
                    $this->misplacedFault(MisplacedPageLayout::class),
                ];

                $findings = self::validatorFindings(PageLayoutNameValidator::class, ['tests/Fixtures/PageLayoutNames']);
                $actual = $this->textsOf($findings);

                $this->assertSame(
                    $expected,
                    $actual,
                );
            }

            public function test_every_abstract_page_object_is_a_named_and_placed_layout(): void
            {
                $actual = CodeValidatorRegistry::findingsOf(PageLayoutNameValidator::class);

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

            /**
             * @param  string  $page
             * @return string
             */
            private function misnamedFault(string $page): string
            {
                return "{$page} is not named a layout";
            }

            /**
             * @param  string  $page
             * @return string
             */
            private function misplacedFault(string $page): string
            {
                return "{$page} is not in a Layouts folder";
            }
        };
    }
}
