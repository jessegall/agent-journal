<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use Override;

/**
 * Installs a version of an agent's files in the shared publishing folder the agents' Docker mounts: writes the files into
 * a folder of the version, checks each, and only then points the agent's current link at it.
 */
final readonly class DockerFilePublisher implements FilePublisher
{
    /**
     * The current link.
     */
    private const string CURRENT_LINK = 'current';

    public function __construct(
        private JournalFilesystem $files,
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
     * Points the actor's current link at the version in one rename, so a turn reads all of one version or of the other;
     * each delivery makes its own new link, and a link that did not move in is refused.
     */
    #[Override]
    public function select(string $actorId, string $digest): void
    {
        $current = $this->folderOf($actorId).'/'.self::CURRENT_LINK;
        $target = self::versionFolderOf($digest);
        $next = "{$current}.".Str::random(12);

        $this->files->link($target, $next);

        $this->moveLink($next, $current, $target, $digest);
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
     * Renames the new link over the current one, and removes it and refuses the version when the current link does not
     * point at the target afterwards.
     */
    private function moveLink(string $next, string $current, string $target, string $digest): void
    {
        if (! $this->isMoved($next, $current, $target)) {
            $this->files->delete($next);

            throw PublicationRefused::notSelected($digest);
        }
    }

    /**
     * Moves the new link in place, and says whether it then leads to the target.
     */
    private function isMoved(string $next, string $current, string $target): bool
    {
        return $this->files->move($next, $current) && $this->isLinkTo($current, $target);
    }

    /**
     * Writes the file into the version's folder unless it holds it already, readable by the agents' user, and checks it.
     */
    private function writeFile(string $versionFolder, AgentFile $file): void
    {
        $path = "{$versionFolder}/{$file->destination()->relative}";
        $contents = $file->contents();

        if ($this->isWritten($path, $contents)) {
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
     * Whether the path already holds a file with these contents.
     */
    private function isWritten(string $path, string $contents): bool
    {
        return $this->files->exists($path) && $this->files->hash($path, 'sha256') === hash('sha256', $contents);
    }

    /**
     * Whether the link at the path points at the target.
     */
    private function isLinkTo(string $link, string $target): bool
    {
        $pointsAtTarget = $this->files->linkTarget($link)->filter(
            static fn (string $found): bool => $found === $target,
        );

        return $pointsAtTarget->isDefined();
    }
}
