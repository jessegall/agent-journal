<?php

declare(strict_types=1);

namespace Domain\Shelves;

use Domain\Shelves\Books\Book;

final class ShelvesDomain
{
    public function books(): array
    {
        return [Book::class, 'Domain\\Shelves\\Books\\Cover'];
    }
}
