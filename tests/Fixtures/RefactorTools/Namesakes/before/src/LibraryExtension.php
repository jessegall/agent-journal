<?php

declare(strict_types=1);

namespace Library;

use Library\Shelves\ShelvesDomain;

final class LibraryExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class];
    }
}
