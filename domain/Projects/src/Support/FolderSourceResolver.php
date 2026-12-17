<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Projects\StorageFormat;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Container\Attributes\Config;

/**
 * Where the agents' Docker finds a project's storage: a volume by its name, a folder as it is inside the shared projects
 * folder, or else where the server gave it.
 */
final readonly class FolderSourceResolver
{
    public function __construct(
        private SharedProjectsFolder $sharedFolder,
        #[Config('project-exports.daemon_root')]
        private string $exportsFolder,
    ) {}

    /**
     * The storage's place in the agents' Docker: a volume by its name, a folder by its path there; a folder is refused
     * where the installation has no host folders.
     */
    public function sourceOf(ProjectStorage $storage): string
    {
        StorageFormat::assertKnown($storage->format);

        if ($storage->type->is(StorageType::Volume)) {
            return $storage->location;
        }

        $this->sharedFolder->assertAvailable();

        if ($this->sharedFolder->contains($storage->location)) {
            return $storage->location;
        }

        return "{$this->exportsFolder}/{$storage->id}";
    }
}
