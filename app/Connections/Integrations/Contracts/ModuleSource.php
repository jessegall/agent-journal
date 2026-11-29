<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Contracts;

/**
 * Where a module's wrapper code comes from; its folder is relative to that code's root.
 */
interface ModuleSource
{
    public function folder(): string;
}
