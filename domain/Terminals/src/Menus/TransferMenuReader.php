<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuButtonData;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Data\MenuNoticeData;
use App\Http\TerminalMenus\Data\MenuProgressData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuItemMark;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Enums\MenuTarget;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Enums\TransferStep;
use Domain\Terminals\Dto\TransferChoice;
use Domain\Terminals\Dto\TransferState;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Number;

/**
 * Reads the screen of a transfer of files at the step it is at. The files chosen are kept with the transfer, as the
 * project page keeps them; whether the Git history goes along is kept on the screen.
 */
final readonly class TransferMenuReader
{
    /**
     * The key of the row that sends the Git history along or leaves it out.
     */
    public const string HISTORY = 'history';

    public function __construct(
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * The transfer's screen, sending the history along or not.
     */
    public function transferMenuOf(
        ProjectContract $project,
        TransferState $transfer,
        bool $includesHistory,
    ): TransferMenu {
        $heading = self::headingOf($transfer->direction);
        $line = "{$this->journalName} · {$project->name}";
        $steps = self::stepsOf($transfer, $includesHistory);
        $chosen = [self::HISTORY => $includesHistory ? 'yes' : 'no'];

        return new TransferMenu($heading, $line, $steps, $chosen, self::refreshAddressOf($transfer));
    }

    /**
     * The path of the file a row of the screen stands for.
     *
     * @param  TransferState  $transfer
     * @param  string  $key
     * @return Option<TransferChoice>
     */
    public function choiceOf(TransferState $transfer, string $key): Option
    {
        $chosen = array_find(
            $transfer->choices,
            static fn (TransferChoice $choice): bool => self::keyOf($choice) === $key,
        );

        return Option::fromValue($chosen);
    }

    /**
     * Send your files or Get files.
     */
    private static function headingOf(TransferDirection $direction): string
    {
        return match ($direction) {
            TransferDirection::Send => __('terminals.menus.transfer.heading.send'),
            TransferDirection::Get => __('terminals.menus.transfer.heading.get'),
        };
    }

    /**
     * Where the screen is read again while the journal works; none while it waits for the user or once it is over.
     *
     * @param  TransferState  $transfer
     * @return Option<string>
     */
    private static function refreshAddressOf(TransferState $transfer): Option
    {
        if ($transfer->step->isWorking()) {
            return new Some(route('terminals.menus.transfer', $transfer->transferId, false));
        }

        return None::create();
    }

    /**
     * What the screen shows at the transfer's step.
     *
     * @param  TransferState  $transfer
     * @param  bool  $includesHistory
     * @return list<MenuButtonData|MenuListData|MenuNoticeData|MenuProgressData>
     */
    private static function stepsOf(TransferState $transfer, bool $includesHistory): array
    {
        return match ($transfer->step) {
            TransferStep::Comparing => [Menu::spinner('comparing', __('terminals.menus.transfer.comparing'))],
            TransferStep::Choosing => self::choosingStepsOf($transfer, $includesHistory),
            TransferStep::Moving => [Menu::spinner('moving', __('terminals.menus.transfer.moving'))],
            TransferStep::Completed => [self::noticeOf($transfer->step)],
            TransferStep::Failed => [self::noticeOf($transfer->step), self::againList()],
        };
    }

    /**
     * The files that differ, each chosen or left out, whether the history goes along, and the button that moves them.
     *
     * @param  TransferState  $transfer
     * @param  bool  $includesHistory
     * @return list<MenuButtonData|MenuListData|MenuNoticeData>
     */
    private static function choosingStepsOf(TransferState $transfer, bool $includesHistory): array
    {
        $unsupportedNotices = self::unsupportedNoticesOf($transfer->unsupported);

        if ($transfer->choices === []) {
            return [self::nothingNoticeOf($transfer->direction), ...$unsupportedNotices];
        }

        $address = route('terminals.menus.transfer-choose', $transfer->transferId, false);
        $fileItems = [];

        foreach ($transfer->choices as $choice) {
            $fileItems[] = self::itemOf($choice, $address);
        }

        return [
            Menu::pagedList('files', $fileItems),
            ...self::historyListsOf($transfer->direction, $includesHistory, $address),
            ...$unsupportedNotices,
            ...self::moveButtonsOf($transfer->direction, $transfer->choices),
        ];
    }

    /**
     * The files neither side can send, such as a link to outside the folder, or nothing when there are none.
     *
     * @param  list<string>  $unsupported
     * @return list<MenuNoticeData>
     */
    private static function unsupportedNoticesOf(array $unsupported): array
    {
        if ($unsupported === []) {
            return [];
        }

        $notice = PageNoticeData::of(
            Icon::Terminal,
            __('terminals.menus.transfer.unsupported'),
            implode(', ', $unsupported),
        );

        return [Menu::notice($notice, MenuRole::Warning)];
    }

    /**
     * The row for the Git history when files are sent; a get has none.
     *
     * @param  TransferDirection  $direction
     * @param  bool  $includesHistory
     * @param  string  $address  Where a choice on the transfer is sent.
     * @return list<MenuListData>
     */
    private static function historyListsOf(TransferDirection $direction, bool $includesHistory, string $address): array
    {
        if ($direction->is(TransferDirection::Get)) {
            return [];
        }

        $historyItem = self::historyItemOf($includesHistory, $address);

        return [Menu::list('more', [$historyItem])];
    }

    /**
     * A file as a row: what happens to it, or that it is left out; choosing it puts it in or leaves it out.
     */
    private static function itemOf(TransferChoice $choice, string $address): TerminalMenuItemData
    {
        $key = self::keyOf($choice);
        $item = self::toggleItemOf($key, $choice->change->path, $address);

        if ($choice->isChosen) {
            $label = $choice->change->type->label();
            $size = Number::fileSize($choice->change->bytes);

            return $item->withMark(MenuItemMark::Ticked, "{$label} · {$size}");
        }

        return $item->withMark(
            MenuItemMark::Unticked,
            __('terminals.menus.transfer.left_out'),
        );
    }

    /**
     * The key of a file's row, short whatever the length of its path.
     */
    private static function keyOf(TransferChoice $choice): string
    {
        return hash('xxh128', $choice->change->path);
    }

    /**
     * The row that sends the Git history along or leaves it out.
     */
    private static function historyItemOf(bool $includesHistory, string $address): TerminalMenuItemData
    {
        $label = __('terminals.menus.transfer.history.label');

        if ($includesHistory) {
            return self::toggleItemOf(self::HISTORY, $label, $address)->withMark(
                MenuItemMark::Ticked,
                __('terminals.menus.transfer.history.yes'),
            );
        }

        return self::toggleItemOf(self::HISTORY, $label, $address)->withMark(
            MenuItemMark::Unticked,
            __('terminals.menus.transfer.history.no'),
        );
    }

    /**
     * A row of the transfer that choosing puts in or leaves out, the screen taking the place of the open one.
     */
    private static function toggleItemOf(string $button, string $label, string $address): TerminalMenuItemData
    {
        $toggle = MenuAction::postChoice($address, 'transfer', $button, target: MenuTarget::Open);

        return TerminalMenuItemData::of($button, $label)->onSelect($toggle);
    }

    /**
     * The row that compares the files again after a transfer failed.
     */
    private static function againList(): MenuListData
    {
        return Menu::list('more', [
            TerminalMenuItemData::of(
                'again',
                __('terminals.menus.transfer.again'),
            )->onSelect(MenuAction::goOn()),
        ]);
    }

    /**
     * Send 3 files or Get 3 files; nothing while no file is chosen.
     *
     * @param  TransferDirection  $direction
     * @param  list<TransferChoice>  $choices
     * @return list<MenuButtonData>
     */
    private static function moveButtonsOf(TransferDirection $direction, array $choices): array
    {
        $chosen = array_filter($choices, static fn (TransferChoice $choice): bool => $choice->isChosen);
        $count = count($chosen);

        if ($count === 0) {
            return [];
        }

        $label = match ($direction) {
            TransferDirection::Send => trans_choice('terminals.menus.transfer.move.send', $count),
            TransferDirection::Get => trans_choice('terminals.menus.transfer.move.get', $count),
        };

        return [Menu::button('move', $label)->onSelect(MenuAction::item('run_transfer'))];
    }

    /**
     * A notice that nothing differs in the direction.
     */
    private static function nothingNoticeOf(TransferDirection $direction): MenuNoticeData
    {
        $text = match ($direction) {
            TransferDirection::Send => __('terminals.menus.transfer.nothing.send'),
            TransferDirection::Get => __('terminals.menus.transfer.nothing.get'),
        };

        $notice = PageNoticeData::of(Icon::Terminal, __('terminals.menus.transfer.nothing.title'), $text);

        return Menu::notice($notice, MenuRole::Good);
    }

    /**
     * A notice that the transfer is done or failed.
     */
    private static function noticeOf(TransferStep $step): MenuNoticeData
    {
        if ($step->is(TransferStep::Completed)) {
            $completed = PageNoticeData::of(
                Icon::Terminal,
                __('terminals.menus.transfer.completed.title'),
                __('terminals.menus.transfer.completed.text'),
            );

            return Menu::notice($completed, MenuRole::Good);
        }

        $failed = PageNoticeData::of(
            Icon::Terminal,
            __('terminals.menus.transfer.failed.title'),
            __('terminals.menus.transfer.failed.text'),
        );

        return Menu::notice($failed, MenuRole::Danger);
    }
}
