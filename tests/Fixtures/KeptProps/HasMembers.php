<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Screens\Attributes\KeptValue;

/**
 * The members of the board its page shows.
 */
trait HasMembers
{
    /**
     * @var list<string>
     */
    #[KeptValue('board')]
    public array $members = [];
}
