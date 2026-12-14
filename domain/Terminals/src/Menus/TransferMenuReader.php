<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Sections\MenuButtonData;
use App\Http\TerminalMenus\Sections\MenuListData;
use App\Http\TerminalMenus\Sections\MenuNoticeData;
use App\Http\TerminalMenus\Sections\MenuProgressData;
use App\Http\TerminalMenus\Sections\MenuTextData;
use Domain\Projects\Data\TransferChoiceData;
use Domain\Projects\Data\TransferViewData;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
    public function transferMenuOf(Project $project, ProjectTransfer $transfer, bool $includesHistory): TransferMenu
    {
        $heading = self::headingOf($transfer->direction);
        $line = "{$this->journalName} · {$project->name}";
        $steps = self::stepsOf($transfer, $includesHistory);
        $chosen = [self::HISTORY => $includesHistory ? 'yes' : 'no'];

        return new TransferMenu($heading, $line, $steps, self::refreshAddressOf($transfer), $chosen);
    }

    /**
     * The path of the file a row of the screen stands for.
     *
     * @param  ProjectTransfer  $transfer
     * @param  string  $key
     * @return Option<TransferChoiceData>
     */
    public function choiceOf(ProjectTransfer $transfer, string $key): Option
    {
        $choices = self::viewOf($transfer)->choices;

        $chosen = array_find($choices, static fn (TransferChoiceData $choice): bool => self::keyOf($choice) === $key);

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
     * @param  ProjectTransfer  $transfer
     * @return Option<string>
     */
    private static function refreshAddressOf(ProjectTransfer $transfer): Option
    {
        return match ($transfer->status) {
            ProjectTransferStatus::Previewing,
            ProjectTransferStatus::Sending,
            ProjectTransferStatus::Ready => new Some(route('terminals.menus.transfer', $transfer->id, false)),
            ProjectTransferStatus::Previewed,
            ProjectTransferStatus::Completed,
            ProjectTransferStatus::Failed => None::create(),
        };
    }

    /**
     * What the screen shows at the transfer's step.
     *
     * @param  ProjectTransfer  $transfer
     * @param  bool  $includesHistory
     * @return list<MenuButtonData|MenuListData|MenuNoticeData|MenuProgressData|MenuTextData>
     */
    private static function stepsOf(ProjectTransfer $transfer, bool $includesHistory): array
    {
        return match ($transfer->status) {
            ProjectTransferStatus::Previewing => [Menu::spinner('comparing', __('terminals.menus.transfer.comparing'))],
            ProjectTransferStatus::Previewed => self::choosingStepsOf($transfer, $includesHistory),
            ProjectTransferStatus::Sending, ProjectTransferStatus::Ready => [Menu::spinner('moving', __('terminals.menus.transfer.moving'))],
            ProjectTransferStatus::Completed => [self::noticeOf($transfer->status)],
            ProjectTransferStatus::Failed => [
                self::noticeOf($transfer->status),
                self::againList(),
            ],
        };
    }

    /**
     * The files that differ, each chosen or left out, whether the history goes along, and the button that moves them.
     *
     * @param  ProjectTransfer  $transfer
     * @param  bool  $includesHistory
     * @return list<MenuButtonData|MenuListData|MenuNoticeData|MenuTextData>
     */
    private static function choosingStepsOf(ProjectTransfer $transfer, bool $includesHistory): array
    {
        $view = self::viewOf($transfer);
        $unsupportedTexts = self::unsupportedTextsOf($view->unsupported);

        if ($view->choices === []) {
            return [
                self::nothingNoticeOf($transfer->direction),
                ...$unsupportedTexts,
            ];
        }

        $fileItems = array_map(self::itemOf(...), $view->choices);

        return [
            Menu::pagedList('files', $fileItems),
            ...self::historyListsOf($transfer->direction, $includesHistory),
            ...$unsupportedTexts,
            ...self::moveButtonsOf($transfer->direction, $view->choices),
        ];
    }

    /**
     * The files neither side can send, such as a link to outside the folder, or nothing when there are none.
     *
     * @param  list<string>  $unsupported
     * @return list<MenuTextData>
     */
    private static function unsupportedTextsOf(array $unsupported): array
    {
        if ($unsupported === []) {
            return [];
        }

        return [
            Menu::text([__('terminals.menus.transfer.unsupported'), ...$unsupported]),
        ];
    }

    /**
     * The transfer as the project page shows it: its files with whether each is chosen.
     */
    private static function viewOf(ProjectTransfer $transfer): TransferViewData
    {
        return TransferViewData::of($transfer->direction, new Some($transfer));
    }

    /**
     * The row for the Git history when files are sent; a get has none.
     *
     * @param  TransferDirection  $direction
     * @param  bool  $includesHistory
     * @return list<MenuListData>
     */
    private static function historyListsOf(TransferDirection $direction, bool $includesHistory): array
    {
        if ($direction->is(TransferDirection::Get)) {
            return [];
        }

        $historyItem = self::historyItemOf($includesHistory);

        return [
            Menu::list('more', [$historyItem]),
        ];
    }

    /**
     * A file as a row: what happens to it, or that it is left out.
     */
    private static function itemOf(TransferChoiceData $choice): ListPageItemData
    {
        $item = ListPageItemData::of(self::keyOf($choice), $choice->path, Icon::Terminal, '');

        if ($choice->isChosen) {
            return $item->withLine("{$choice->change} · {$choice->size}");
        }

        return $item->withLine(__('terminals.menus.transfer.left_out'));
    }

    /**
     * The key of a file's row, short whatever the length of its path.
     */
    private static function keyOf(TransferChoiceData $choice): string
    {
        return hash('xxh128', $choice->path);
    }

    /**
     * The row that sends the Git history along or leaves it out.
     */
    private static function historyItemOf(bool $includesHistory): ListPageItemData
    {
        $item = ListPageItemData::of(self::HISTORY, __('terminals.menus.transfer.history.label'), Icon::Terminal, '');

        if ($includesHistory) {
            return $item->withLine(__('terminals.menus.transfer.history.yes'));
        }

        return $item->withLine(__('terminals.menus.transfer.history.no'));
    }

    /**
     * The row that compares the files again after a transfer failed.
     */
    private static function againList(): MenuListData
    {
        return Menu::list('more', [
            ListPageItemData::of('again', __('terminals.menus.transfer.again'), Icon::Terminal, ''),
        ]);
    }

    /**
     * Send 3 files or Get 3 files; nothing while no file is chosen.
     *
     * @param  TransferDirection  $direction
     * @param  list<TransferChoiceData>  $choices
     * @return list<MenuButtonData>
     */
    private static function moveButtonsOf(TransferDirection $direction, array $choices): array
    {
        $chosen = array_filter($choices, static fn (TransferChoiceData $choice): bool => $choice->isChosen);
        $count = count($chosen);

        if ($count === 0) {
            return [];
        }

        $label = match ($direction) {
            TransferDirection::Send => trans_choice('terminals.menus.transfer.move.send', $count),
            TransferDirection::Get => trans_choice('terminals.menus.transfer.move.get', $count),
        };

        return [
            Menu::button('move', $label),
        ];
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

        return Menu::notice(PageNoticeData::of(Icon::Terminal, __('terminals.menus.transfer.nothing.title'), $text), MenuRole::Good);
    }

    /**
     * A notice that the transfer is done or failed.
     */
    private static function noticeOf(ProjectTransferStatus $status): MenuNoticeData
    {
        if ($status->is(ProjectTransferStatus::Completed)) {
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

        return Menu::notice($failed, MenuRole::Warning);
    }
}
