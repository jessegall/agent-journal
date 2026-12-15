<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Keys\MenuKey;

/**
 * What a key does on a terminal screen: its name, which the shell runs, its label in the key line and the key it is
 * usually on. A new action is a new class.
 */
abstract readonly class MenuAction
{
    /**
     * The action's name, which the shell runs when its key is pressed.
     */
    abstract public function name(): string;

    /**
     * The word the key line shows beside the key.
     */
    abstract public function label(): string;

    /**
     * The key the action is usually on.
     */
    abstract public function key(): MenuKey;

    /**
     * The action's own values, which the menu library hands to what its type does; none for most actions.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return [];
    }

    /**
     * What the menu library does when the action is chosen: its type and its values, as plain JSON.
     *
     * @return array{type: string, values: array<string, mixed>}
     */
    final public function selection(): array
    {
        return [
            'type' => $this->name(),
            'values' => $this->values(),
        ];
    }

    /**
     * The same action on another key.
     */
    final public function on(MenuKey $key): MenuAction
    {
        return new KeyedAction($this, $key);
    }

    /**
     * The action on its key, as the key line shows it and the screen binds it.
     */
    final public function hint(): MenuKeyData
    {
        return MenuKeyData::from([
            'key' => $this->key()->name(),
            'label' => $this->label(),
            'input' => $this->key()->input(),
            'onSelect' => $this->selection(),
        ]);
    }
}
