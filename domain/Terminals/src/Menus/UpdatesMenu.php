<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Terminals\Enums\UpdateAnswer;
use Override;

/**
 * The question whether the terminals of a journal on this computer take its newest files by themselves. It opens with
 * journal updates, or over a running driver when its user asks for it in the chat.
 */
#[TerminalKey('updates')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/updates.json')]
final class UpdatesMenu extends TerminalMenu
{
    /**
     * The action that keeps the answer on this computer.
     */
    public const string ACTION = 'keep_updates';

    /**
     * The value of the action that holds the answer.
     */
    public const string ANSWER = 'answer';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'terminals.menus.updates';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.journal}'),
            Menu::lead([$this->text('explain'), $this->text('explain_restart')]),
            // The first one is chosen by an Enter that was meant for the driver.
            Menu::list('answers', [$this->answerItem(UpdateAnswer::Ask), $this->answerItem(UpdateAnswer::Always)]),
            Menu::choiceKeys(),
        ];
    }

    /**
     * The item of an answer, chosen while it holds.
     */
    private function answerItem(UpdateAnswer $answer): TerminalMenuItemData
    {
        return $this->item($answer->value)
            ->withMarkOf("mark_{$answer->value}")
            ->onSelectWithKey(self::ACTION, self::ANSWER);
    }
}
