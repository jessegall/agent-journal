<?php

declare(strict_types=1);

namespace Acme\Library;

use Acme\Library\Shelves\ShelvesDomain;

final class LibraryExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class];
    }
}
