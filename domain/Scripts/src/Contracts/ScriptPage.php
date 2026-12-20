<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Engine\Options\Option;

/**
 * A page a script may open for a user with REDIRECT, such as the page of the record an event is about.
 */
interface ScriptPage
{
    /**
     * The address of the page for the values, when the actor may see it; none when it may not.
     *
     * @param  object  $values
     * @return Option<string>
     */
    public function addressFor(object $values): Option;
}
