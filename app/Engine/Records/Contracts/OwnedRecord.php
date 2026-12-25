<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Options\Option;

/**
 * A record that belongs to the actor that made it or got it.
 */
interface OwnedRecord
{
    /**
     * The actor it belongs to, if any.
     *
     * @return Option<string>
     */
    public function ownerActorId(): Option;
}
