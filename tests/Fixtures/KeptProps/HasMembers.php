<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Screens\Attributes\KeptProp;

/**
 * The members of the board its page shows.
 */
trait HasMembers
{
    /**
     * @var list<string>
     */
    #[KeptProp('board')]
    public array $members = [];
}
