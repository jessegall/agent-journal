<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Offline\ReplaceInstallMenu;

#[TerminalMenuTest(ReplaceInstallMenu::class)]
final class ReplaceInstallMenuTest extends EngineTestCase
{
    public function test_the_screen_is_known_by_its_key(): void
    {
        $response = $this->app->make(ReplaceInstallMenu::class)->toMenuResponse();

        $this->assertSame('install-replace', $response->key);
    }

    public function test_the_question_keeps_everything_first_and_deletes_second(): void
    {
        $confirm = $this->app->make(ReplaceInstallMenu::class)->toMenuResponse()->sections[1];

        $this->assertSame('confirm', $confirm->type);

        $this->assertSame(
            [
                [
                    'keep',
                    new Cancel()->selection(),
                ],
                [
                    'replace',
                    new GoOn()->selection(),
                ],
            ],
            array_map(static fn ($item): array => [
                $item->key,
                $item->onSelect,
            ], $confirm->items),
        );
    }

    public function test_the_keys_choose_move_on_and_cancel(): void
    {
        $keys = $this->app->make(ReplaceInstallMenu::class)->toMenuResponse()->sections[2];

        $this->assertSame(
            [
                new Choose()->selection(),
                new Next()->selection(),
                new Cancel()->selection(),
            ],
            array_map(static fn ($key): array => $key->onSelect, $keys->keys),
        );
    }
}
