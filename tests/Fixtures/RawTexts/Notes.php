<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

final class Notes
{
    public function emptyNotice(): string
    {
        return $this->isOpen()
            ? 'No note yet'
            : __('notes.empty_notice');
    }

    public function route(): string
    {
        return 'notes.index';
    }

    private function isOpen(): bool
    {
        return true;
    }
}
