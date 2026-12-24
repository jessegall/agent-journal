<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * A model a provider's driver runs, such as Claude's sonnet.
 */
interface DriverModel
{
    /**
     * The value the model is stored and passed under.
     */
    public function key(): string;

    /**
     * What the model is called on a screen.
     */
    public function label(): string;
}
