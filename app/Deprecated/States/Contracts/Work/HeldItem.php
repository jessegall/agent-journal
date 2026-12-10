<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * One record an agent holds in hand in a work state, such as a task or a plan, known by its record's id.
 *
 * @deprecated
 */
interface HeldItem
{
    /**
     * The id of the record held, by which the list in hand finds and moves it.
     */
    public function heldId(): string;
}
