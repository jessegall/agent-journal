<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ListPageLayoutValidator;

final class ListPageLayoutTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ListPageLayout';

    public function test_a_list_page_cannot_supply_its_list_or_header(): void
    {
        $actual = ArchitectureTester::findings(ListPageLayoutValidator::class, [base_path(self::FIXTURE)]);

        $this->assertSame(
            [self::FIXTURE.'/domain/Notes/resources/js/pages/notes/Index.vue'],
            $actual,
        );
    }

    public function test_project_list_pages_let_the_layout_draw_the_header_and_list(): void
    {
        $this->assertSame([], ArchitectureTester::findingsOf(ListPageLayoutValidator::class));
    }
}
