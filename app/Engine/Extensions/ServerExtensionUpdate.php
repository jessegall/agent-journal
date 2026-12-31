<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\FetchExtensionUpdate\FetchExtensionUpdateCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\LookForNewVersion\LookForNewVersionCommand;
use App\Engine\Extensions\Dto\ExtensionFetchNote;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Enums\ExtensionFetchState;
use App\Engine\Extensions\Exceptions\ExtensionInstallRefused;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Enums\ExtensionFailure;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Brings an installed extension to its newest version for whoever works on the server itself, in the name of an owner.
 */
final readonly class ServerExtensionUpdate
{
    /**
     * The seconds a repository gets to answer, and those an install gets to end.
     */
    private const int SECONDS_FOR_REPOSITORY = 900;

    private const int SECONDS_FOR_INSTALL = 3600;

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $actor,
        private ExtensionInstallSupport $support,
        private ExtensionFetchNotes $notes,
        private UpdateFolder $folder,
        private LoggerInterface $log,
    ) {}

    /**
     * Has the repository of the extension asked for its newest version, and gives whether that is newer.
     */
    public function hasNewer(string $extensionId): bool
    {
        $this->support->assertSupported();

        $since = CarbonImmutable::now()->startOfSecond();

        $this->commands->dispatch(new LookForNewVersionCommand($extensionId));

        $looked = fn (): Option => Extension::findById($extensionId)->filter(self::wasLookedAt(?, $since));

        $extension = $this->firstOf($looked, self::SECONDS_FOR_REPOSITORY)
            ->filterNot(static fn (Extension $found): bool => $found->newest_unreachable)
            ->getOrThrow(RepositoryRefused::unreachable());

        return $extension->installedVersion()
            ->filter(static fn (ExtensionVersion $installed): bool => $extension->hasNewerThan($installed->commit))
            ->isDefined();
    }

    /**
     * Reads the files of the newest version and gives that version.
     */
    public function fetch(string $extensionId, Actor $owner): ExtensionVersionResource
    {
        $asked = (string) Str::ulid();
        $update = new FetchExtensionUpdateCommand($extensionId, $asked);

        $this->actor->actingAs($owner->actorId(), fn (): mixed => $this->commands->dispatch($update));

        $versionId = $this->firstOf(fn (): Option => $this->endedFetch($owner, $asked), self::SECONDS_FOR_REPOSITORY)
            ->flatMap(static fn (ExtensionFetchNote $note): Option => $note->versionId)
            ->getOrThrow(RepositoryRefused::unreachable());

        return ExtensionVersion::query()->findOrFail($versionId)->asResource();
    }

    /**
     * What keeps the version from running in this journal, a line each; none when it is compatible.
     *
     * @param  string  $versionId
     * @return list<string>
     */
    public function refusalsOf(string $versionId): array
    {
        $refusals = ExtensionVersion::query()->findOrFail($versionId)->refusalList();

        return array_map(static fn (ExtensionRefusal $refusal): string => $refusal->words(), $refusals);
    }

    /**
     * Has the version installed as the button of its page does, and waits until it runs; refuses with what went wrong.
     */
    public function install(string $package, ExtensionVersionResource $version, Actor $owner): void
    {
        $since = CarbonImmutable::now()->startOfSecond();
        $install = new InstallExtensionCommand($version->id);

        $this->actor->actingAs($owner->actorId(), fn (): mixed => $this->commands->dispatch($install));

        $this->log->info('An extension is updated from the command line of the server.', [
            'extension' => $package,
            'version' => $version->version,
            'commit' => $version->commit,
        ]);

        $failure = $this->firstOf(fn (): Option => $this->endedInstall($version->id, $since), self::SECONDS_FOR_INSTALL)
            ->filter(static fn (ExtensionRun $run): bool => $run->hasFailed());

        foreach ($failure as $run) {
            throw ExtensionInstallRefused::failed(self::reasonOf($run));
        }
    }

    /**
     * The first answer there is, looked for once a second; none when the seconds are over.
     *
     * @template TAnswer
     *
     * @param  Closure(): Option<TAnswer>  $look
     * @param  int  $seconds
     * @return Option<TAnswer>
     */
    private function firstOf(Closure $look, int $seconds): Option
    {
        for ($second = 0; $second < $seconds; $second++) {
            $answer = $look();

            if ($answer->isDefined()) {
                return $answer;
            }

            Sleep::for(1)->second();
        }

        return new None();
    }

    /**
     * Whether the repository answered, or did not, since that time.
     */
    private static function wasLookedAt(Extension $extension, CarbonImmutable $since): bool
    {
        return $extension->newest_tried_at !== null && $extension->newest_tried_at->gte($since);
    }

    /**
     * The fetch once it ended, found or not; none while it still looks.
     *
     * @param  Actor  $owner
     * @param  string  $asked
     * @return Option<ExtensionFetchNote>
     */
    private function endedFetch(Actor $owner, string $asked): Option
    {
        return $this->notes->of($owner->actorId())
            ->filter(static fn (ExtensionFetchNote $note): bool => $note->asked->select($asked)->isDefined())
            ->filterNot(static fn (ExtensionFetchNote $note): bool => $note->state->is(ExtensionFetchState::Looking));
    }

    /**
     * The install of the version once it ended since that time; none while it still runs.
     *
     * @param  string  $versionId
     * @param  CarbonImmutable  $since
     * @return Option<ExtensionRun>
     */
    private function endedInstall(string $versionId, CarbonImmutable $since): Option
    {
        return $this->folder->extensionRun()
            ->filter(static fn (ExtensionRun $run): bool => $run->id === Str::lower($versionId))
            ->filter(static fn (ExtensionRun $run): bool => $run->finished->filter($since->lte(...))->isDefined());
    }

    /**
     * What went wrong, with the words of the page or the check when there are any.
     */
    private static function reasonOf(ExtensionRun $run): string
    {
        $failure = $run->failure->getOrElse(ExtensionFailure::Interrupted);

        return implode(' ', [$failure->words(), ...$run->detail]);
    }
}
