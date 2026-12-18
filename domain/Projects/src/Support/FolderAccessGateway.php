<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\FolderAccessReading;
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

    /**
     * The remove.
     */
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
     * Requests the folder under the grant; requesting twice requests once.
     */
    public function give(string $grantId, string $folder): void
    {
        $this->add(implode(' ', [self::GIVE, $grantId, $folder]));
    }

    /**
     * Requests that the server take away the folder of the grant.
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
        $kept = collect($this->linesOf($this->requested))
            ->reject(str_contains(?, " {$grantId}"))
            ->all();

        $this->write($this->requested, $kept);
    }

    /**
     * What the script did with every folder, each file read once: the grants given, those refused with why, and whether
     * it waits while agents run.
     */
    public function outcomes(): FolderAccessReading
    {
        $givenIds = array_map(self::grantIdOf(...), $this->linesOf($this->bound));
        $refusals = [];

        foreach ($this->linesOf($this->refusal) as $line) {
            $grantId = self::grantIdOf($line);

            $refusals[$grantId] = substr($line, strlen($grantId) + 1);
        }

        return FolderAccessReading::from([
            'givenIds' => $givenIds,
            'refusals' => $refusals,
            'isWaitingForAgents' => $this->isWaitingForAgents(),
        ]);
    }

    /**
     * Whether the server gives the agents' Docker the folder of the grant now.
     */
    public function isGiven(string $grantId): bool
    {
        return $this->outcomes()->isGiven($grantId);
    }

    /**
     * Whether the script waits until the running agents are done.
     */
    private function isWaitingForAgents(): bool
    {
        return $this->read($this->status)->map(trim(...))->select('waiting')->isDefined();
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
        $lines = [];

        foreach ($this->read($path) as $text) {
            $lines = explode("\n", $text);
        }

        return array_values(array_filter($lines, self::holdsText(...)));
    }

    /**
     * Whether the line holds more than spaces.
     */
    private static function holdsText(string $line): bool
    {
        return Option::fromValue(trim($line))->isDefined();
    }

    /**
     * What the file holds; none when it is not there.
     *
     * @param  string  $path
     * @return Option<string>
     */
    private function read(string $path): Option
    {
        $file = self::fileAt($path);

        if ($this->files->exists($file)) {
            return new Some($this->files->get($file));
        }

        return new None();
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

        $text = implode(array_map(static fn (string $line): string => "{$line}\n", $lines));

        $this->files->put($file, $text);
    }

    /**
     * The grant a line of the script's files is about: its first word.
     */
    private static function grantIdOf(string $line): string
    {
        return explode(' ', $line, 2)[0];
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
