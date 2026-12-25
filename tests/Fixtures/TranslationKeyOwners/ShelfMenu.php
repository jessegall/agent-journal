<?php

declare(strict_types=1);

namespace Tests\Fixtures\TranslationKeyOwners;

/**
 * A terminal screen that looks its rows up by the value of a case, and tells an agent of a full shelf.
 */
final class ShelfMenu
{
    /**
     * The prefix of the screen's texts.
     */
    protected function textPrefix(): string
    {
        return 'book-shelves.menu';
    }

    /**
     * The row of an answer.
     */
    protected function rowOf(ShelfAnswer $answer): mixed
    {
        return $this->item($answer->value);
    }

    /**
     * What an agent reads of a full shelf.
     */
    protected function notice(): string
    {
        return __('book-shelves.prompts.full');
    }

    /**
     * What is left to do on a shelf of the status.
     */
    protected function nextOf(ShelfStatus $status): string
    {
        return __('book-shelves.reader.next.'.$status->value);
    }
}
