<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Contracts\ModuleSource;

/**
 * Wrapper code that travels with the manifest, in a folder of the module's own package.
 */
final readonly class PackageSource implements ModuleSource
{
    public function __construct(private string $folder) {}

    public function folder(): string
    {
        return $this->folder;
    }
}
