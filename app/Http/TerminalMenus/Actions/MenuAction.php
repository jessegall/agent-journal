<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Enums\MenuTarget;
use App\Http\TerminalMenus\Keys\MenuKey;

/**
 * What a key, a button or an item of a terminal screen does: its name for the scripts, its label, its usual key and what
 * it needs to know. An action of one screen is made in that screen.
 */
final readonly class MenuAction
{
    /**
     * @param  string  $name
     * @param  string  $label
     * @param  MenuKey  $key
     * @param  array<string, string>  $values
     */
    private function __construct(
        private string $name,
        private string $label,
        private MenuKey $key,
        private array $values,
    ) {}

    /**
     * Leaves the screen and changes nothing.
     */
    public static function cancel(): self
    {
        return self::named('cancel', __('core.terminal_menus.actions.cancel'), MenuKey::escape());
    }

    /**
     * Chooses the item in hand.
     */
    public static function choose(): self
    {
        return self::named('choose', __('core.terminal_menus.actions.choose'), MenuKey::enter());
    }

    /**
     * Empties the field in hand.
     */
    public static function clearField(): self
    {
        return self::named('clear_field', __('core.terminal_menus.actions.clear_field'), MenuKey::control('u'));
    }

    /**
     * Closes the screen.
     */
    public static function close(): self
    {
        return self::named('close', __('core.terminal_menus.actions.close'), MenuKey::enter());
    }

    /**
     * Deletes the character before the cursor.
     */
    public static function deleteCharacter(): self
    {
        $label = __('core.terminal_menus.actions.delete_character');

        return self::named('delete_character', $label, MenuKey::backspace());
    }

    /**
     * Edits the item in hand.
     */
    public static function edit(): self
    {
        return self::named('edit', __('core.terminal_menus.actions.edit'), MenuKey::enter());
    }

    /**
     * Shows the screen the journal answers with at the address.
     */
    public static function fetchMenu(string $address, MenuTarget $target = MenuTarget::Above): self
    {
        return self::item('fetch_menu', [
            'address' => $address,
            'target' => $target->value,
        ]);
    }

    /**
     * Goes back to the screen before.
     */
    public static function goBack(): self
    {
        return self::named('go_back', __('core.terminal_menus.actions.back'), MenuKey::escape());
    }

    /**
     * Goes on to the next screen.
     */
    public static function goOn(): self
    {
        return self::named('go_on', __('core.terminal_menus.actions.continue'), MenuKey::enter());
    }

    /**
     * Installs Docker on the machine.
     */
    public static function installDocker(): self
    {
        return self::runStep('installer/steps/install-docker.sh');
    }

    /**
     * What choosing an item does.
     *
     * @param  string  $name  what the scripts call it
     * @param  array<string, string>  $values
     * @return self
     */
    public static function item(string $name, array $values = []): self
    {
        return new self($name, __('core.terminal_menus.actions.choose'), MenuKey::enter(), $values);
    }

    /**
     * Moves through the items.
     */
    public static function move(): self
    {
        return self::named('move', __('core.terminal_menus.actions.move'), MenuKey::upDown());
    }

    /**
     * Moves the cursor one character back.
     */
    public static function moveCursorLeft(): self
    {
        return self::named('move_cursor_left', __('core.terminal_menus.actions.move_cursor_left'), MenuKey::left());
    }

    /**
     * Moves the cursor one character on.
     */
    public static function moveCursorRight(): self
    {
        return self::named('move_cursor_right', __('core.terminal_menus.actions.move_cursor_right'), MenuKey::right());
    }

    /**
     * An action on its usual key, with what it needs to know.
     *
     * @param  string  $name  what the scripts call it
     * @param  string  $label
     * @param  MenuKey  $key
     * @param  array<string, string>  $values
     * @return self
     */
    public static function named(string $name, string $label, MenuKey $key, array $values = []): self
    {
        return new self($name, $label, $key, $values);
    }

    /**
     * Goes to the next item.
     */
    public static function next(): self
    {
        return self::named('next', __('core.terminal_menus.actions.next'), MenuKey::tab());
    }

    /**
     * Goes to the next tab.
     */
    public static function nextTab(): self
    {
        return self::named('next_tab', __('core.terminal_menus.actions.next_tab'), MenuKey::right());
    }

    /**
     * Opens the address kept under the value in the browser.
     */
    public static function openInBrowser(string $value): self
    {
        $label = __('core.terminal_menus.actions.open_in_browser');

        return self::named('open_in_browser', $label, MenuKey::letter('o'), ['value' => $value]);
    }

    /**
     * Opens a page of the journal in the browser.
     */
    public static function openPage(string $address): self
    {
        return self::item('open_page', ['address' => $address]);
    }

    /**
     * Sends the choice of a screen to the journal and shows the screen it answers with.
     */
    public static function postChoice(
        string $address,
        string $screen,
        string $button,
        MenuTarget $target = MenuTarget::Above,
    ): self {
        return self::item('post_choice', [
            'address' => $address,
            'screen' => $screen,
            'button' => $button,
            'target' => $target->value,
        ]);
    }

    /**
     * Goes to the item before.
     */
    public static function previous(): self
    {
        return self::named('previous', __('core.terminal_menus.actions.previous'), MenuKey::up());
    }

    /**
     * Goes to the tab before.
     */
    public static function previousTab(): self
    {
        return self::named('previous_tab', __('core.terminal_menus.actions.previous_tab'), MenuKey::left());
    }

    /**
     * Ends the driver.
     */
    public static function quit(): self
    {
        return self::named('quit', __('core.terminal_menus.actions.quit'), MenuKey::escape());
    }

    /**
     * Runs a step of the release, by its path.
     */
    public static function runStep(string $step): self
    {
        return self::item('run_step', ['step' => $step]);
    }

    /**
     * Keeps a value for the screens after it.
     */
    public static function setValue(string $name, string $value): self
    {
        return self::item('set_value', [
            'name' => $name,
            'value' => $value,
        ]);
    }

    /**
     * Shows how Docker is installed by hand.
     */
    public static function showDockerGuide(): self
    {
        return self::runStep('installer/steps/docker-guide.sh');
    }

    /**
     * Starts what the screen offers.
     */
    public static function start(): self
    {
        return self::named('start', __('core.terminal_menus.actions.start'), MenuKey::enter());
    }

    /**
     * Starts the installation from the beginning.
     */
    public static function startOver(): self
    {
        return self::item('start_over');
    }

    /**
     * Shows or hides the log of the work; the script fills in which of the two.
     */
    public static function toggleLog(): self
    {
        return self::named('toggle_details', '{state.details_label}', MenuKey::letter('d'));
    }

    /**
     * Switches the option in hand on or off.
     */
    public static function toggleOption(): self
    {
        return self::named('toggle_option', __('core.terminal_menus.actions.toggle_option'), MenuKey::space());
    }

    /**
     * Does what failed once more.
     */
    public static function tryAgain(): self
    {
        return self::named('try_again', __('core.terminal_menus.actions.try_again'), MenuKey::enter());
    }

    /**
     * What the scripts call the action.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * The same action on another key.
     */
    public function on(MenuKey $key): self
    {
        return clone ($this, ['key' => $key]);
    }

    /**
     * What the scripts carry out: the name of the action with its values.
     */
    public function selection(): MenuSelectionData
    {
        return MenuSelectionData::from([
            'type' => $this->name,
            'values' => $this->values,
        ]);
    }

    /**
     * The action as a hint of the key line.
     */
    public function hint(): MenuKeyData
    {
        return MenuKeyData::from([
            'key' => $this->key->name(),
            'label' => $this->label,
            'input' => $this->key->input(),
            'onSelect' => $this->selection(),
        ]);
    }

    /**
     * The key that does it.
     */
    public function key(): MenuKey
    {
        return $this->key;
    }
}
