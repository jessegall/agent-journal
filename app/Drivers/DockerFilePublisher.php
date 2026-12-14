<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use App\Engine\Publishing\Resources\PublicationVersionResource;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Installs a version of an agent's files in the shared publishing folder the agents' Docker mounts: writes the files into
 * a folder of the version, checks each, and only then points the agent's current link at it.
 */
final readonly class DockerFilePublisher implements FilePublisher
{
    private const string CURRENT_LINK = 'current';

    public function __construct(
        private Filesystem $files,
        #[Config('journal.publishing.root')]
        private string $root,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function install(string $actorId, PublicationVersionResource $version, array $files): string
    {
        $actorFolder = "{$this->root}/{$actorId}";
        $versionFolder = "versions/{$version->number}";

        foreach ($files as $file) {
            $this->write("{$actorFolder}/{$versionFolder}", $file);
        }

        $this->pointAt($actorFolder, $versionFolder);

        return $actorFolder;
    }

    /**
     * Writes the file into the version's folder unless it holds it already, readable by the agents' user, and checks it.
     */
    private function write(string $versionFolder, AgentFile $file): void
    {
        $path = "{$versionFolder}/{$file->destination()->relative}";
        $contents = $file->contents();
        $isWritten = $this->files->exists($path) && $this->files->hash($path, 'sha256') === hash('sha256', $contents);

        if ($isWritten) {
            return;
        }

        $this->files->ensureDirectoryExists(dirname($path), 0755);
        $this->files->put($path, $contents);
        $this->files->chmod($path, 0644);

        $isIntact = $this->files->hash($path, 'sha256') === hash('sha256', $contents);

        if (! $isIntact) {
            throw PublicationRefused::path($file->destination()->relative);
        }
    }

    /**
     * Points the actor's current link at the version in one rename, so a turn reads all of one version or of the other.
     */
    private function pointAt(string $actorFolder, string $versionFolder): void
    {
        $next = "{$actorFolder}/".self::CURRENT_LINK.'.next';

        $this->files->delete($next);

        $this->files->link($versionFolder, $next);
        $this->files->move($next, "{$actorFolder}/".self::CURRENT_LINK);
    }
}
