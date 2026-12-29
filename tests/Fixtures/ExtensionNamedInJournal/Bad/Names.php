<?php

declare(strict_types=1);

namespace App\Engine\Fixtures;

use TestLibrary\Shelves\ShelvesDomain;

final class Names
{
    public function domain(): string
    {
        return ShelvesDomain::class;
    }

    public function table(): string
    {
        return 'test_library_loans';
    }
}
