<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Tests\Fixtures\Screens\BoardNotesScreen;
use Tests\Fixtures\Screens\BoardOtherNotesScreen;
use Tests\Fixtures\Screens\BoardPage;
use Tests\Fixtures\Screens\BoardsDomain;
use Tests\Fixtures\Screens\BoardTasksScreen;
use Tests\Fixtures\Screens\TwinBoardsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChildScreenRegistry::class)]
final class ChildScreenRegistryTest extends EngineTestCase
{
    public function test_children_of_one_position_come_out_by_their_key(): void
    {
        $this->runDomain(BoardsDomain::class);

        $children = $this->domain(ChildScreenRegistry::class)->childrenOf(BoardPage::class);

        $this->assertSame([BoardNotesScreen::class, BoardTasksScreen::class], $children);
    }

    public function test_a_second_child_with_a_key_its_page_has_already_is_refused(): void
    {
        $this->runDomain(TwinBoardsDomain::class);

        $this->expectExceptionObject(
            ChildScreenRefused::sameKey(BoardNotesScreen::class, BoardOtherNotesScreen::class),
        );

        $this->domain(ChildScreenRegistry::class);
    }
}
