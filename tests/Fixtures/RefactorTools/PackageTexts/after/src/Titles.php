<?php

declare(strict_types=1);

namespace Domain\Shelves;

final class Titles
{
    public function all(): array
    {
        return [__('library.book.title'), __('library.prompts.shelve')];
    }
}
