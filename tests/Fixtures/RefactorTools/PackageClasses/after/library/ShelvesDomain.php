<?php

declare(strict_types=1);

namespace Domain\Library;

use Domain\Library\Books\Book;

final class ShelvesDomain
{
    public function books(): array
    {
        return [Book::class, 'Domain\Library\Books\Cover'];
    }
}
