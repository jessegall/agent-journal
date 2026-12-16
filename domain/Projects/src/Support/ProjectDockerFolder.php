<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Where one generation of a project folder keeps its own Docker: the socket its agent reaches, and the volume of the
 * daemon's data.
 */
final class ProjectDockerFolder extends JournalDto
{
    /**
     * The daemon prefix.
     */
    private const string DAEMON_PREFIX = 'journal-project-docker-';

    public function __construct(
        public readonly string $root,
        #[Ulid]
        public readonly string $storageId,
        public readonly string $generation,
    ) {}

    /**
     * The folder that holds the daemon's socket, mounted into the agent's container.
     */
    public function socket(): string
    {
        return "{$this->folder()}/socket";
    }

    /**
     * The volume that holds the daemon's images, containers and volumes; Docker gives a new one the owner the image gives
     * the folder, so the rootless daemon can take it.
     */
    public function dataVolume(): string
    {
        return $this->daemonName();
    }

    /**
     * The name of the daemon's container.
     */
    public function daemonName(): string
    {
        $key = Str::lower("{$this->storageId}-{$this->generation}");

        return self::DAEMON_PREFIX.$key;
    }

    /**
     * The folder of this folder generation, which holds its socket folder.
     */
    public function folder(): string
    {
        return "{$this->root}/{$this->storageId}/{$this->generation}";
    }
}
