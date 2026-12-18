<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\SetupMenu;

#[EngineTest(SetupMenu::class)]
final class SetupMenuTest extends EngineTestCase
{
    public function test_a_setup_never_started_offers_start(): void
    {
        $actor = $this->actor();

        $this->assertSame([route('setup.connect')], $this->hrefsOf('welcome', $actor));
    }

    public function test_a_skipped_setup_offers_start_and_restart_as_its_buttons_do(): void
    {
        $actor = $this->actor();

        $this->dispatch(new RecordSetupProgressCommand('welcome', RecordSetupProgressData::from([
            'change' => SetupRunChange::Skip,
            'stage' => 1,
        ])));

        $restart = route('setups.update', ['setup' => 'welcome', 'change' => SetupRunChange::Restart->value]);

        $this->assertSame([route('setup.connect'), $restart], $this->hrefsOf('welcome', $actor));
    }

    public function test_an_unknown_setup_is_unavailable(): void
    {
        $this->assertTrue($this->open('no-such-setup', $this->actor())->isEmpty());
    }

    /**
     * The addresses of the setup menu's actions, in order.
     *
     * @param  string  $setupKey
     * @param  Actor  $actor
     * @return list<string|null>
     */
    private function hrefsOf(string $setupKey, Actor $actor): array
    {
        $items = $this->open($setupKey, $actor)->get()->toArray()['groups'][0]['items'];

        return array_map(static fn (array $item): string|null => $item['action']['page']['href'], $items);
    }

    /**
     * The menu of the setup, as the actor opens it.
     *
     * @param  string  $setupKey
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $setupKey, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => SetupMenu::KEY, 'subject' => $setupKey, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
