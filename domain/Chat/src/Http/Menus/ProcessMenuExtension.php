<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Data\CommandCardData;
use Domain\Chat\Support\RecordCardRegistry;
use Override;

/**
 * Adds Open, to where its card opens it, Copy command and Stop to the menu of a command.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class ProcessMenuExtension implements MenuExtension
{
    public function __construct(private RecordCardRegistry $cards) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $reference = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Process::class));

        foreach ($reference as $record) {
            foreach (Process::findById($record->id) as $process) {
                return $menu
                    ->withGroup($this->openGroupOf($record))
                    ->withGroup(self::copyGroupOf($process))
                    ->withGroup(self::stopGroupOf($process));
            }
        }

        return $menu;
    }

    /**
     * Copy command, with the command alone.
     */
    public static function copyGroupOf(Process $process): MenuGroupData
    {
        $copy = CopyTextMenuActionData::from(['text' => $process->command]);

        return MenuGroupData::items('clipboard', [
            MenuItemData::action('copy-command', __('chat.terminal_command_menu.copy_command'), $copy, Icon::Copy),
        ]);
    }

    /**
     * Stop, while the command can be stopped.
     */
    public static function stopGroupOf(Process $process): MenuGroupData
    {
        $actions = [];

        foreach (CommandCardData::stopOf($process->asResource()) as $stop) {
            $actions[] = $stop->withIcon(Icon::Stop);
        }

        return MenuGroupData::ofActions('stop', $actions);
    }

    /**
     * The item that goes to where the card of the command opens it.
     */
    private function openGroupOf(RecordReference $record): MenuGroupData
    {
        $actions = [];

        foreach ($this->cards->cardsOf([$record]) as $card) {
            $actions[] = PageActionData::visit(__('core.frontend.words.open'), $card->href)->withIcon(Icon::Continue);
        }

        return MenuGroupData::ofActions('card', $actions);
    }
}
