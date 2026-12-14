<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;
use PhpOption\Option;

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
    public function write(string $actorId, string $digest, array $files): void
    {
        $versionFolder = $this->folderOf($actorId).'/'.self::versionFolderOf($digest);

        foreach ($files as $file) {
            $this->writeFile($versionFolder, $file);
        }
    }

    /**
     * Points the actor's current link at the version in one rename, so a turn reads all of one version or of the other.
     */
    #[Override]
    public function select(string $actorId, string $digest): void
    {
        $actorFolder = $this->folderOf($actorId);
        $next = "{$actorFolder}/".self::CURRENT_LINK.'.next';

        $this->files->delete($next);

        $this->files->link(self::versionFolderOf($digest), $next);
        $this->files->move($next, "{$actorFolder}/".self::CURRENT_LINK);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folderOf(string $actorId): string
    {
        return "{$this->root}/{$actorId}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $actorId, string $digest, string $relative): Option
    {
        $path = $this->folderOf($actorId).'/'.self::versionFolderOf($digest)."/{$relative}";

        return Option::fromValue($path)->filter($this->files->isFile(...))->map($this->files->get(...));
    }

    /**
     * The folder of the version of that digest, relative to the actor's folder.
     */
    private static function versionFolderOf(string $digest): string
    {
        return "versions/{$digest}";
    }

    /**
     * Writes the file into the version's folder unless it holds it already, readable by the agents' user, and checks it.
     */
    private function writeFile(string $versionFolder, AgentFile $file): void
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
}
