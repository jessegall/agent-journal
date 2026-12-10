<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use App\Engine\Docker\Dtos\Mount;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use App\Deprecated\Projects\Dtos\ProjectExport;

/**
 * The mounts an agent's container gets for a project: the export at /projects/<folder> with its .journal masked, or the
 * agent's linked worktree there and at its machine path with the repository's .git, so Git's links hold; all writable only when the
 * folder passed the write check.
 *
 * @deprecated
 */
final class ProjectMountConfiguration extends Dto
{
    private const string JOURNAL_FOLDER = '.journal';

    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        private readonly ProjectExport $export,
        private readonly string $containerFolder,
        public readonly bool $isWritable,
        private readonly string|null $checkoutPath = null,
        private readonly int $folderGeneration = 0,
    ) {}

    /**
     * The same project worked in through the agent's linked worktree at the path inside the project.
     */
    public function inCheckout(string $relativePath): self
    {
        return clone ($this, ['checkoutPath' => $relativePath]);
    }

    /**
     * Where the agent's commands start: the project's folder.
     */
    public function workingFolder(): string
    {
        return $this->containerFolder;
    }

    public function mountDigest(): string
    {
        $position = [
            $this->projectId,
            $this->export->hostPath,
            $this->folderGeneration,
        ];

        $description = json_encode($position, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $description);
    }

    /**
     * @return list<Mount>
     */
    public function mounts(): array
    {
        $isReadOnly = ! $this->isWritable;
        $journalMask = Mount::mask($this->workingFolder().'/'.self::JOURNAL_FOLDER);

        if ($this->checkoutPath === null) {
            return [
                new Mount($this->export->daemonPath, $this->workingFolder(), $isReadOnly),
                $journalMask,
            ];
        }

        $checkout = "{$this->export->daemonPath}/{$this->checkoutPath}";
        $hostCheckout = "{$this->export->hostPath}/{$this->checkoutPath}";

        return [
            new Mount($checkout, $this->workingFolder(), $isReadOnly),
            $journalMask,
            new Mount($checkout, $hostCheckout, $isReadOnly),
            Mount::mask($hostCheckout.'/'.self::JOURNAL_FOLDER),
            new Mount("{$this->export->daemonPath}/.git", "{$this->export->hostPath}/.git", $isReadOnly),
        ];
    }
}
