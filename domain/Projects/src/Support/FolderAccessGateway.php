<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Domain\Projects\Enums\ProjectStorageStatus;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The files the journal and scripts/folder-access.sh on the server share: the requests to give or take a folder, the folders
 * given, the refusals with why, and whether the script waits while agents run.
 */
final readonly class FolderAccessGateway
{
    /**
     * The word a request to give a folder starts with.
     */
    private const string GIVE = 'give';

    private const string REMOVE = 'take';

    public function __construct(
        private Filesystem $files,
        #[Config('project-exports.asked')]
        private string $requested,
        #[Config('project-exports.list')]
        private string $bound,
        #[Config('project-exports.refusal')]
        private string $refusal,
        #[Config('project-exports.status')]
        private string $status,
    ) {}

    /**
     * Asks for the folder under the grant; asking twice asks once.
     */
    public function give(string $grantId, string $folder): void
    {
        $this->add(implode(' ', [self::GIVE, $grantId, $folder]));
    }

    /**
     * Asks the server to take away the folder of the grant.
     */
    public function remove(string $grantId): void
    {
        $this->add(implode(' ', [self::REMOVE, $grantId]));
    }

    /**
     * Drops the request of the grant that waits.
     */
    public function cancel(string $grantId): void
    {
        $kept = collect($this->linesOf($this->requested))->reject(static fn (string $line): bool => str_contains($line, " {$grantId}"))->all();

        $this->write($this->requested, $kept);
    }

    /**
     * Where the folder of the grant stands on the server, with why in words; none when the script did not handle it yet.
     *
     * @param  string  $grantId
     * @return array{ProjectStorageStatus, string}|null
     */
    public function outcomeOf(string $grantId): array|null
    {
        foreach ($this->linesOf($this->bound) as $line) {
            if (str_starts_with($line, "{$grantId} ")) {
                return [
                    ProjectStorageStatus::Ready,
                    '',
                ];
            }
        }

        foreach ($this->linesOf($this->refusal) as $line) {
            if (str_starts_with($line, "{$grantId} ")) {
                return [
                    ProjectStorageStatus::Refused,
                    substr($line, strlen($grantId) + 1),
                ];
            }
        }

        return null;
    }

    /**
     * Whether the server gives the agents' Docker the folder of the grant now.
     */
    public function isGiven(string $grantId): bool
    {
        $outcome = $this->outcomeOf($grantId);

        return $outcome !== null && $outcome[0]->is(ProjectStorageStatus::Ready);
    }

    /**
     * Whether the script waits until the running agents are done.
     */
    public function isWaitingForAgents(): bool
    {
        return trim($this->read($this->status)) === 'waiting';
    }

    /**
     * Adds the line to the requests unless it is there.
     */
    private function add(string $line): void
    {
        $lines = $this->linesOf($this->requested);

        if (! in_array($line, $lines, true)) {
            $this->write($this->requested, [...$lines, $line]);
        }
    }

    /**
     * The lines of the file that hold something.
     *
     * @param  string  $path
     * @return list<string>
     */
    private function linesOf(string $path): array
    {
        return array_values(array_filter(explode("\n", $this->read($path)), static fn (string $line): bool => trim($line) !== ''));
    }

    /**
     * What the file holds; nothing when it is not there.
     */
    private function read(string $path): string
    {
        $file = self::fileAt($path);

        if ($this->files->exists($file)) {
            return $this->files->get($file);
        }

        return '';
    }

    /**
     * Writes the lines to the file.
     *
     * @param  string  $path
     * @param  array<string>  $lines
     */
    private function write(string $path, array $lines): void
    {
        $file = self::fileAt($path);

        $this->files->ensureDirectoryExists(dirname($file));

        $text = implode('', array_map(static fn (string $line): string => "{$line}\n", $lines));

        $this->files->put($file, $text);
    }

    /**
     * The file a setting names: as written when it is a full path, else in the installation.
     */
    private static function fileAt(string $path): string
    {
        if (str_starts_with($path, '/')) {
            return $path;
        }

        return base_path($path);
    }
}
