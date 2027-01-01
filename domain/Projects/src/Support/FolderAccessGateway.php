<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Dto\FolderAccessReading;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;

/**
 * The files the journal and scripts/folder-access.sh on the server share: the requests to give or take a folder, the folders
 * given, the refusals with why, and whether the script waits while agents run.
 */
#[Scoped]
final readonly class FolderAccessGateway
{
    /**
     * The word a request to give a folder starts with.
     */
    private const string GIVE = 'give';

    /**
     * The word a request to take a folder away starts with.
     */
    private const string REMOVE = 'take';

    /**
     * The name of the file that holds a request, before the grant it is about.
     */
    private const string REQUEST = 'request';

    /**
     * The name the script gives that file while it settles the request.
     */
    private const string CLAIMED = 'claimed';

    public function __construct(
        private Filesystem $files,
        #[Config('projects.folder_access.requests')]
        private string $requests,
        #[Config('projects.folder_access.reports')]
        private string $reports,
        #[Config('projects.folder_access.unconfirmed')]
        private string $unconfirmed,
        #[Config('projects.folder_access.list')]
        private string $bound,
        #[Config('projects.folder_access.refusal')]
        private string $refusal,
        #[Config('projects.folder_access.status')]
        private string $status,
    ) {}

    /**
     * Requests the folder under the grant, in place of what was requested for the grant before.
     */
    public function give(string $grantId, string $folder): void
    {
        $this->write($grantId, implode(' ', [self::GIVE, $grantId, $folder]));
    }

    /**
     * Requests that the server take away the folder of the grant.
     */
    public function remove(string $grantId): void
    {
        $this->write($grantId, implode(' ', [self::REMOVE, $grantId]));
    }

    /**
     * Drops the request of the grant; one the script is settling, or asks about again, is taken away after it.
     */
    public function cancel(string $grantId): void
    {
        $this->files->delete($this->requestFile(self::REQUEST, $grantId));

        if ($this->isClaimed($grantId) || $this->outcomes()->isUnconfirmed($grantId)) {
            $this->remove($grantId);
        }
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

        $unconfirmedIds = $this->linesOf($this->unconfirmed);

        return new FolderAccessReading($givenIds, $refusals, $this->isWaitingForAgents(), $unconfirmedIds);
    }

    /**
     * Whether the server gives the agents' Docker the folder of the grant now.
     */
    public function isGiven(string $grantId): bool
    {
        return $this->outcomes()->isGiven($grantId);
    }

    /**
     * Whether the script holds the request of the grant.
     */
    private function isClaimed(string $grantId): bool
    {
        return $this->files->exists(self::fileAt("{$this->reports}/".self::CLAIMED.".{$grantId}"));
    }

    /**
     * Whether the script waits until the running agents are done.
     */
    private function isWaitingForAgents(): bool
    {
        return $this->read($this->status)->map(trim(...))->select('waiting')->isDefined();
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

        if (! $this->files->exists($file)) {
            return None::create();
        }

        return new Some($this->files->get($file));
    }

    /**
     * Writes the request of the grant beside its place and moves it there, so the script never reads half of one.
     */
    private function write(string $grantId, string $request): void
    {
        $file = $this->requestFile(self::REQUEST, $grantId);
        $written = $this->requestFile('new', $grantId);

        $this->files->ensureDirectoryExists(dirname($file));

        $this->files->put($written, "{$request}\n");

        $this->files->move($written, $file);
    }

    /**
     * The file of that name about the grant in the folder shared with the script.
     */
    private function requestFile(string $name, string $grantId): string
    {
        return self::fileAt("{$this->requests}/{$name}.{$grantId}");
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
