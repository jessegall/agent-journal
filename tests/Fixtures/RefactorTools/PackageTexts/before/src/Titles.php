<?php

declare(strict_types=1);

namespace Domain\Shelves;

final class Titles
{
    public function all(): array
    {
        return [__('shelves.book.title'), __('shelves.prompts.shelve')];
    }
}
