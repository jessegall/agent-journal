<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shows the connected machine's agents and available places.
 */
#[TerminalKey('machine-window')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/machine-window.json')]
final class MachineWindowMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return '{state.name}';
    }

    #[Override]
    protected function textPrefix(): string
    {
        return 'terminals.machines.window';
    }

    #[Override]
    protected function sections(): array
    {
        $agent = TerminalMenuItemData::of('{row.runId}', '{row.name}')->withDetail('{row.status}')
            ->withLine($this->text('agent_line'))
            ->onSelect(MenuAction::item('machine_agent', ['run' => '{row.runId}']));

        $limit = $this->item('limit')->withDetail($this->text('agents_count'))
            ->onSelect(MenuAction::item('machine_limit'));

        $projects = $this->item('projects')->withDetail('{state.projects}');
        $retry = $this->item('retry')->onSelect(MenuAction::item('machine_retry'))->shownWith('offline');
        $settings = $this->item('settings')->onSelect(MenuAction::openInBrowser('settings'))->shownWith('settings');
        $stop = MenuAction::named('machine_stop_confirm', $this->text('stop'), MenuKey::letter('x'));
        $background = MenuAction::named('machine_background_confirm', $this->text('background'), MenuKey::letter('b'));
        $updates = MenuAction::named('machine_updates', $this->text('updates'), MenuKey::letter('u'));

        $plain = [
            $this->item('background')->onSelect($background)->shownWith('plain'),
            $this->item('stop')->onSelect($stop)->shownWith('plain'),
            $this->item('updates')->onSelect($updates)->shownWith('plain'),
        ];

        return [
            Menu::header($this->title(), $this->text('journal_line')),
            Menu::repeatedList('agents', 'agents', $agent),
            Menu::note(['{state.empty}', '{state.update}']),
            Menu::report('facts', [$projects]),
            Menu::list('machine', [$limit, $settings, $retry, ...$plain]),
            Menu::keys([$background, $stop, $updates, MenuAction::goBack()]),
        ];
    }
}
