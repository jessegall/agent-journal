<?php

declare(strict_types=1);

namespace Tests\Fixtures\TranslationKeys;

final class Notes
{
    public function title(): string
    {
        return __('notes.title');
    }

    public function line(): string
    {
        return __('notes.missing');
    }

    public function board(): string
    {
        return __('notes.words.openBoard');
    }
}
