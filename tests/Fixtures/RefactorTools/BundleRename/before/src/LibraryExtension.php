<?php

declare(strict_types=1);

namespace Extension\Library;

use Extension\Library\Loans\LoansDomain;
use Extension\Library\Shelves\ShelvesDomain;

final class LibraryExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
