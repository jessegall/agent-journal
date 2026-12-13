<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Illuminate\Container\Attributes\Config;

/**
 * The folder of the server that the agents' Docker has already, where a project folder needs no access of its own.
 */
final readonly class SharedProjectsFolder
{
    public function __construct(
        #[Config('journal.projects.host_folder')]
        private string|null $folder = null,
    ) {}

    /**
     * Whether the folder lies inside the shared projects folder.
     */
    public function contains(string $folder): bool
    {
        $shared = rtrim((string) $this->folder, '/');

        return $shared !== '' && str_starts_with($folder, "{$shared}/");
    }
}
