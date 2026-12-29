<?php

declare(strict_types=1);

namespace Extension\Archive;

use Extension\Archive\Loans\LoansDomain;
use Extension\Archive\Shelves\ShelvesDomain;

final class ArchiveExtension
{
    public function domains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
