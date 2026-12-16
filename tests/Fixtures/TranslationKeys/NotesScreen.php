<?php

declare(strict_types=1);

namespace Tests\Fixtures\TranslationKeys;

/**
 * A terminal screen that looks its texts up by name under its prefix: its line and its row are used, its missing text is
 * not there, and a method it hands on as a callable looks nothing up.
 */
final class NotesScreen
{
    /**
     * The prefix of the screen's texts.
     */
    protected function textPrefix(): string
    {
        return 'notes.screen';
    }

    /**
     * The screen's texts in order.
     *
     * @return list<mixed>
     */
    protected function sections(): array
    {
        return [
            $this->header(),
            $this->item('open'),
            $this->text('gone'),
            array_map($this->item(...), ['open']),
        ];
    }
}
