<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Offline\InstallRequirementsMenu;

#[TerminalMenuTest(InstallRequirementsMenu::class)]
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

        $this->assertSame(
            [
                'docker',
                'docker_running',
                'version',
                'address',
                'space',
                'earlier',
            ],
            array_map(static fn ($item): string => $item->key, $report->items),
        );
    }

    public function test_the_keys_go_on_and_quit(): void
    {
        $keys = $this->app->make(InstallRequirementsMenu::class)->toMenuResponse()->sections[2];

        $this->assertSame(
            [
                new GoOn()->selection(),
                new Quit()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
