<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PageLayoutNameValidator;
use Tests\Fixtures\PageLayoutNames\DemoBasePage;
use Tests\Fixtures\PageLayoutNames\MisplacedPageLayout;
use Tests\Architecture\TestCase;

/**
 * Every abstract page object is a layout: its name ends in Layout and it lives in a Layouts folder (app/Http/Layouts, a
 * domain's src/Http/Layouts); only the root PageObject does not.
 */
final class PageLayoutNamesTest extends TestCase
{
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
}
