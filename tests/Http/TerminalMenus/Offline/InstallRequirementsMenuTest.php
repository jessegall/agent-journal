<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\InstallRequirementsMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallRequirementsMenu::class)]
final class InstallRequirementsMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(InstallRequirementsMenu::class)->toMenuResponse();

        $this->assertSame('install-requirements', $response->key);
    }

    public function test_every_requirement_is_an_item_that_only_reports(): void
    {
        $report = $this->app->make(InstallRequirementsMenu::class)->toMenuResponse()->sections[1];

        $this->assertFalse($report->isChoosable);

        $actual = array_map(static fn ($item): string => $item->key, $report->items);

        $this->assertSame(
            ['docker', 'docker_running', 'version', 'address', 'space', 'earlier'],
            $actual,
        );
    }

    public function test_the_keys_go_on_and_quit(): void
    {
        $keys = $this->app->make(InstallRequirementsMenu::class)->toMenuResponse()->sections[2];
        $expected = [MenuAction::goOn()->selection(), MenuAction::quit()->selection()];
        $actual = array_map(static fn ($key): MenuSelectionData => $key->onSelect, $keys->keys);

        $this->assertEquals(
            $expected,
            $actual,
        );
    }
}
