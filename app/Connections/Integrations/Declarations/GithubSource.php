<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Contracts\ModuleSource;

/**
 * Wrapper code hosted in a separate GitHub repository, fetched at its pinned ref when the module is installed.
 */
final readonly class GithubSource implements ModuleSource
{
    public function __construct(public string $repository, public string $ref, private string $folder) {}

    public function folder(): string
    {
        return $this->folder;
    }
}
