<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Commands\NoteUnreachableRepository\NoteUnreachableRepositoryCommand;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\Dto\RepositoryRefs;
use App\Engine\Git\Dto\RepositoryVersion;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Git\RepositoryFetcher;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * Asks the repository of an installed extension whether it has something newer, and notes the answer.
 */
final readonly class NewVersionLook
{
    private const int SHORT_COMMIT_LENGTH = 7;

    public function __construct(
        private RepositoryFetcher $fetcher,
        private CommandBus $commands,
    ) {}

    /**
     * Looks once, with the account the installed version was read with; a repository that does not answer is noted as such only for
     * a look a user pressed for.
     */
    public function look(Extension $extension, bool $isPressed): void
    {
        foreach ($extension->installedVersion() as $installed) {
            $this->lookFor($extension, $installed, $isPressed);
        }
    }

    /**
     * Notes the newest there is beside the installed version, or that the repository did not answer.
     */
    private function lookFor(Extension $extension, ExtensionVersion $installed, bool $isPressed): void
    {
        // The account it was installed with may be gone, which reads as a repository that does not answer.
        try {
            $newest = $this->newestFor($extension, $installed);
        } catch (RepositoryRefused|ModelNotFoundException) {
            $this->commands->dispatch(new NoteUnreachableRepositoryCommand($extension->id, $isPressed));

            return;
        }

        $this->commands->dispatch(new NoteNewestVersionCommand($extension->id, $newest->commit, $newest->name));
    }

    /**
     * The newest of what the installed version follows: its branch, else the releases, else the default branch.
     */
    private function newestFor(Extension $extension, ExtensionVersion $installed): RepositoryVersion
    {
        $address = RepositoryAddress::typed($extension->address)->getOrThrow(RepositoryRefused::unreachable());
        $actorId = $installed->readerActorId($extension);
        $refs = $this->fetcher->newestOf($address, $actorId, $installed->followed_branch, $installed->read_account_id);

        if ($installed->followed_branch->isDefined()) {
            return self::commitAsVersion($refs);
        }

        return self::newestRelease($refs, $installed)->getOrElse(self::commitAsVersion($refs));
    }

    /**
     * The highest release, or what is installed when that is no lower; none for a repository without releases.
     *
     * @param  RepositoryRefs  $refs
     * @param  ExtensionVersion  $installed
     * @return Option<RepositoryVersion>
     */
    private static function newestRelease(RepositoryRefs $refs, ExtensionVersion $installed): Option
    {
        $release = array_find($refs->versions, static fn (RepositoryVersion $found): bool => $found->isRelease());

        if ($release === null) {
            return new None();
        }

        $current = new RepositoryVersion($installed->version, $installed->commit);

        if ($current->isRelease() && $release->orderWith($current) >= 0) {
            return new Some($current);
        }

        return new Some($release);
    }

    /**
     * @param  RepositoryRefs  $refs
     * @return RepositoryVersion
     */
    private static function commitAsVersion(RepositoryRefs $refs): RepositoryVersion
    {
        return new RepositoryVersion(Str::take($refs->commit, self::SHORT_COMMIT_LENGTH), $refs->commit);
    }
}
