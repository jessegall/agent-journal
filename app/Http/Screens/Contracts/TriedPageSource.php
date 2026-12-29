<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Names pages with a record that a try of an extension opens too, such as a chat.
 */
interface TriedPageSource
{
    /**
     * The addresses of the pages, as the actor opens them; none when there is no record to open.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function addressesFor(Actor $actor): array;
}
