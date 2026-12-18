<?php

declare(strict_types=1);

namespace Tests\Fixtures\TranslationKeys\TerminalMenus;

/**
 * A screen whose texts are looked up by the screen it inherits from: its title and the choice it names, with its line.
 */
final class PickNoteMenu extends PickMenu
{
    /**
     * The prefix of the screen's texts.
     */
    protected function textPrefix(): string
    {
        return 'notes.pick';
    }

    /**
     * The choices by their word.
     *
     * @return list<string>
     */
    protected function choices(): array
    {
        return [
            'newest',
        ];
    }

    /**
     * The status of a note in words.
     */
    public function statusOf(string $status): string
    {
        return __("notes.status.{$status}");
    }
}
