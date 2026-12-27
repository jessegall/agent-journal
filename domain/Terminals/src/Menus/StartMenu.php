<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Enums\CreationFieldType;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Terminals\Dto\StartSettings;
use Override;

/**
 * The first screen in a connected folder: the project, what a new chat starts with, and Start.
 */
#[TerminalKey('start')]
final class StartMenu extends TerminalMenu
{
    /**
     * The path the journal command reads the start screen from, and reads it again from while it is open.
     */
    private const string ADDRESS = '/terminal/menus/v1/start';

    public function __construct(public readonly StartSettings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->settings->journalName;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function refreshAddress(): Option
    {
        $query = http_build_query($this->settings->refreshValues);

        return new Some(self::ADDRESS.'?'.$query);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function values(): array
    {
        return $this->settings->values;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $machine = TerminalMenuItemData::of('journal-connect', __('terminals.machines.window.title'))
            ->withDetail('{state.machine_status}')->onSelect(MenuAction::item('open_machine_window'))
            ->shownWith('machine_status');

        $choices = [$machine, ...$this->settings->choiceItems];

        return [
            Menu::header($this->settings->journalName, $this->settings->projectName),
            ...$this->settings->notices,
            Menu::list('settings', $choices),
            Menu::field($this->nameField()),
            Menu::button('start', __('terminals.menus.start.start')),
            Menu::keys($this->settings->keys),
        ];
    }

    /**
     * The text field with the chat's name, which opens with the name the chat would get.
     */
    private function nameField(): CreationFieldData
    {
        $field = [
            'name' => 'name',
            'label' => __('terminals.menus.start.name'),
            'type' => CreationFieldType::Text,
            'placeholder' => null,
        ];

        foreach (Option::fromArraysValue($this->settings->values, 'name') as $name) {
            $field['value'] = $name;
        }

        return CreationFieldData::from($field);
    }
}
