<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainApiContracts;

final readonly class HallsApi implements Halls
{
    /**
     * Its name.
     */
    public function name(): string
    {
        return 'halls';
    }
}
