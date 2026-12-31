<?php

declare(strict_types=1);

namespace App\Http\Contracts;

/**
 * A form request that only goes on once the user typed their password, and names its action from what was sent.
 */
interface RequiresPassword
{
    /**
     * The name of the action the dialog shows, such as Uninstall Notes.
     */
    public function confirmedAction(): string;
}
