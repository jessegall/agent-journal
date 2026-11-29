<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Contracts;

/**
 * Where a module's wrapper code comes from; its folder is relative to that code's root.
 */
interface ModuleSource
{
    /**
     * The folder of the module's code, relative to the root of what was fetched.
     */
    public function folder(): string;
}
