<?php

declare(strict_types=1);

namespace Library;

use Library\Shelves\RacksDomain;

final class LibraryExtension
{
    public function domains(): array
    {
        return [RacksDomain::class];
    }
}
