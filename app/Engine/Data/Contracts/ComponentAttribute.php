<?php

declare(strict_types=1);

namespace App\Engine\Data\Contracts;

/**
 * An attribute that names a Vue component by its path from the resources/js folder of the class it stands on.
 */
interface ComponentAttribute
{
    public string $path { get; }
}
