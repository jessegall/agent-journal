<?php

declare(strict_types=1);

namespace Library;

use Library\Loans\LoansDomain;
use Library\Shelves\ShelvesDomain;

final class LibraryExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
