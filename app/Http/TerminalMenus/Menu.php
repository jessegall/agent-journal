<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Data\MenuButtonData;
use App\Http\TerminalMenus\Data\MenuConfirmData;
use App\Http\TerminalMenus\Data\MenuDetailsData;
use App\Http\TerminalMenus\Data\MenuFieldData;
use App\Http\TerminalMenus\Data\MenuHeaderData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Data\MenuKeysData;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Data\MenuMarkData;
use App\Http\TerminalMenus\Data\MenuNoticeData;
use App\Http\TerminalMenus\Data\MenuProgressData;
use App\Http\TerminalMenus\Data\MenuSpaceData;
use App\Http\TerminalMenus\Data\MenuStepData;
use App\Http\TerminalMenus\Data\MenuStepsData;
use App\Http\TerminalMenus\Data\MenuTabsData;
use App\Http\TerminalMenus\Data\MenuTextData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Enums\MenuTextLook;
use App\Http\TerminalMenus\Exceptions\MenuSectionRefused;

/**
 * Makes the sections a terminal screen is written from, so a screen names its sections and never draws.
 */
final class Menu
{
    /**
     * The items of one page of a paged list, on every screen.
     */
    public const int PAGE_SIZE = 20;

    /**
     * The title of the screen and the line under it.
     */
    public static function header(string $title, string $line): MenuHeaderData
    {
        return MenuHeaderData::of($title, Option::fromValue($line));
    }

    /**
     * The title of the screen with no line under it.
     */
    public static function headerWithoutLine(string $title): MenuHeaderData
    {
        return MenuHeaderData::of($title, None::create());
    }

    /**
     * The header of work that is done: a done sign before its title, and the line under it.
     */
    public static function doneHeader(string $title, string $line): MenuHeaderData
    {
        return MenuHeaderData::done($title, new Some($line));
    }

    /**
     * Lines of plain text, each on a row of its own.
     *
     * @param  list<string>  $lines
     * @return MenuTextData
     */
    public static function text(array $lines): MenuTextData
    {
        return MenuTextData::of($lines, MenuTextLook::Plain);
    }

    /**
     * Lines in the text column: the first in the text colour, the rest muted.
     *
     * @param  list<string>  $lines
     * @return MenuTextData
     */
    public static function lead(array $lines): MenuTextData
    {
        return MenuTextData::of($lines, MenuTextLook::Lead);
    }

    /**
     * Lines centred under a first screen's title: the first in the text colour, the rest muted.
     *
     * @param  list<string>  $lines
     * @return MenuTextData
     */
    public static function greeting(array $lines): MenuTextData
    {
        return MenuTextData::of($lines, MenuTextLook::Greeting);
    }

    /**
     * A line in bold, such as an address to open.
     */
    public static function strong(string $line): MenuTextData
    {
        return MenuTextData::of([$line], MenuTextLook::Strong);
    }

    /**
     * Muted lines, a note beside the rest.
     *
     * @param  list<string>  $lines
     * @return MenuTextData
     */
    public static function note(array $lines): MenuTextData
    {
        return MenuTextData::of($lines, MenuTextLook::Note);
    }

    /**
     * Muted lines in a rounded frame, a note to act on; nothing shows while it has no lines.
     *
     * @param  list<string>  $lines
     * @return MenuTextData
     */
    public static function boxedNote(array $lines): MenuTextData
    {
        return MenuTextData::of($lines, MenuTextLook::Boxed);
    }

    /**
     * The last lines some work printed, shown under it when requested, always as many as the height, with empty lines
     * below while there are fewer; the lines are a mark the values fill in.
     */
    public static function details(string $key, string $title, string $lines, int $height): MenuDetailsData
    {
        return MenuDetailsData::of($key, $title, $lines, $height);
    }

    /**
     * The journal's mark, centred above a first screen's title.
     */
    public static function mark(): MenuMarkData
    {
        return new MenuMarkData();
    }

    /**
     * One more empty row between the sections around it.
     */
    public static function space(): MenuSpaceData
    {
        return new MenuSpaceData();
    }

    /**
     * Rows that only report what was found, such as the checks of an installation; the cursor passes them by.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @return MenuListData
     */
    public static function report(string $key, array $items): MenuListData
    {
        return MenuListData::reporting($key, $items);
    }

    /**
     * Rows that only report, one item repeated for each row of the screen value of that name.
     */
    public static function repeatedReport(string $key, string $valueName, ListPageItemData $item): MenuListData
    {
        return MenuListData::repeatedReport($key, $valueName, $item);
    }

    /**
     * A confirmation before a deletion, framed in Danger, with the choice that keeps everything focused first.
     */
    public static function confirm(
        string $prompt,
        string $consequence,
        TerminalMenuItemData $keep,
        TerminalMenuItemData $delete,
    ): MenuConfirmData {
        return MenuConfirmData::of($prompt, $consequence, $keep, $delete);
    }

    /**
     * A list of the items, all shown.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @return MenuListData
     */
    public static function list(string $key, array $items): MenuListData
    {
        return MenuListData::of($key, $items, 0);
    }

    /**
     * A list of the items, each with its line in Muted under its label.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @return MenuListData
     */
    public static function listWithLinesBelow(string $key, array $items): MenuListData
    {
        return MenuListData::withLinesBelow($key, $items);
    }

    /**
     * A list of one item repeated for each row of the screen value of that name, its {row.<name>} marks filled from the
     * row.
     */
    public static function repeatedList(string $key, string $valueName, ListPageItemData $item): MenuListData
    {
        return MenuListData::repeated($key, $valueName, $item);
    }

    /**
     * A list of the items shown one page at a time.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $items
     * @return MenuListData
     */
    public static function pagedList(string $key, array $items): MenuListData
    {
        return MenuListData::of($key, $items, self::PAGE_SIZE);
    }

    /**
     * A choice of one of the field's options.
     */
    public static function choice(CreationFieldData $field): MenuFieldData
    {
        return self::field($field);
    }

    /**
     * A choice of more of the field's options.
     */
    public static function choices(CreationFieldData $field): MenuFieldData
    {
        return self::field($field);
    }

    /**
     * A field; a type a terminal cannot show, such as several lines, is refused.
     */
    public static function field(CreationFieldData $field): MenuFieldData
    {
        if (! $field->type->isShownInTerminal()) {
            throw MenuSectionRefused::fieldType($field->name, $field->type);
        }

        return MenuFieldData::of($field, None::create());
    }

    /**
     * A text field that shows the value of the screen's state of its name, with the error kept beside it as
     * <name>_error.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  Option<string>  $placeholder
     * @return MenuFieldData
     */
    public static function stateField(string $name, string $label, Option $placeholder = new None()): MenuFieldData
    {
        $field = CreationFieldData::text($name, $label, $placeholder, new Some("{state.{$name}}"));

        return self::fieldWithError($field, "{state.{$name}_error}");
    }

    /**
     * A field with the error its last value got.
     */
    public static function fieldWithError(CreationFieldData $field, string $error): MenuFieldData
    {
        return MenuFieldData::of(self::field($field)->field, new Some($error));
    }

    /**
     * Tabs, with the one of the key open.
     *
     * @param  string  $key
     * @param  list<ListPageItemData>  $tabItems
     * @param  string  $openKey
     * @return MenuTabsData
     */
    public static function tabs(string $key, array $tabItems, string $openKey): MenuTabsData
    {
        return MenuTabsData::of($key, $tabItems, $openKey);
    }

    /**
     * A spinner, for work whose end is not known.
     */
    public static function spinner(string $key, string $label): MenuProgressData
    {
        return MenuProgressData::spinner($key, $label);
    }

    /**
     * Steps in one centred row, each marked by how it stands, such as the steps of an install.
     *
     * @param  string  $key
     * @param  list<MenuStepData>  $steps
     * @return MenuStepsData
     */
    public static function steps(string $key, array $steps): MenuStepsData
    {
        return MenuStepsData::of($key, $steps);
    }

    /**
     * One step of a row of steps, with the mark of the value that holds how it stands.
     */
    public static function step(string $label, string $state): MenuStepData
    {
        return MenuStepData::of($label, $state);
    }

    /**
     * A bar of the work done of its total, with the count beside it, such as Steps 2 of 4.
     */
    public static function progress(string $key, string $label, int|string $done, int|string $total): MenuProgressData
    {
        return MenuProgressData::bar($key, $label, $done, $total);
    }

    /**
     * The work in hand: a spinner and its label, then its bar and percent when its total is known, or the time since it
     * started when not.
     */
    public static function work(
        string $key,
        string $label,
        string $done,
        string $total,
        string $started,
    ): MenuProgressData {
        return MenuProgressData::work($key, $label, $done, $total, $started);
    }

    /**
     * The work in hand whose end is not known: a spinner, its label and the time since it started.
     */
    public static function workSince(string $key, string $label, string $started): MenuProgressData
    {
        return MenuProgressData::workSince($key, $label, $started);
    }

    /**
     * A notice in the colour of what it means.
     */
    public static function notice(PageNoticeData $notice, MenuRole $role): MenuNoticeData
    {
        return MenuNoticeData::of($notice, $role);
    }

    /**
     * A button.
     */
    public static function button(string $key, string $label): MenuButtonData
    {
        return MenuButtonData::of($key, $label);
    }

    /**
     * The key line of a screen of choices: move, choose and go back.
     */
    public static function choiceKeys(): MenuKeysData
    {
        return self::keys([new Move(), new Choose(), new GoBack()]);
    }

    /**
     * The key line of a form: Tab to the next field, Enter to go on, Esc back.
     */
    public static function formKeys(): MenuKeysData
    {
        return self::keys([new Next(), new GoOn(), new GoBack()]);
    }

    /**
     * The key line of a confirmation with buttons: Enter chooses, Tab moves to the next button, Esc cancels.
     */
    public static function confirmKeys(): MenuKeysData
    {
        return self::keys([new Choose(), new Next(), new Cancel()]);
    }

    /**
     * The key line of a screen that only shows something: close it, or quit.
     */
    public static function closeKeys(): MenuKeysData
    {
        return self::keys([new Close(), new Quit()]);
    }

    /**
     * The key line: each action on its key, such as Menu::keys([new Choose(), new GoBack()]).
     *
     * @param  list<MenuAction>  $actions
     * @return MenuKeysData
     */
    public static function keys(array $actions): MenuKeysData
    {
        $hints = array_map(static fn (MenuAction $action): MenuKeyData => $action->hint(), $actions);

        return MenuKeysData::of($hints);
    }
}
