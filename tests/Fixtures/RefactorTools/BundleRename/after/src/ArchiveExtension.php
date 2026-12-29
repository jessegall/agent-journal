<?php

declare(strict_types=1);

namespace Archive;

use Archive\Loans\LoansDomain;
use Archive\Shelves\ShelvesDomain;

final class ArchiveExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
