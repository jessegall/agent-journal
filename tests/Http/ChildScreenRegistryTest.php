<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Tests\Fixtures\Screens\BoardNotesScreen;
use Tests\Fixtures\Screens\BoardOtherNotesScreen;
use Tests\Fixtures\Screens\BoardPage;
use Tests\Fixtures\Screens\BoardTasksScreen;

#[Tests(ChildScreenRegistry::class)]
final class ChildScreenRegistryTest extends EngineTestCase
{
    public function test_children_of_one_position_come_out_by_their_key(): void
    {
        $registry = new ChildScreenRegistry();

        $registry->add(BoardTasksScreen::class);
        $registry->add(BoardNotesScreen::class);

        $this->assertSame([BoardNotesScreen::class, BoardTasksScreen::class], $registry->childrenOf(BoardPage::class));
    }

    public function test_a_second_child_with_a_key_its_page_has_already_is_refused(): void
    {
        $registry = new ChildScreenRegistry();

        $registry->add(BoardNotesScreen::class);

        $this->expectExceptionObject(ChildScreenRefused::sameKey(BoardNotesScreen::class, BoardOtherNotesScreen::class));

        $registry->add(BoardOtherNotesScreen::class);
    }
}
