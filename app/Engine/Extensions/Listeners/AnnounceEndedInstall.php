<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Listeners;

use App\Engine\Extensions\Events\ExtensionInstallEnded;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Enums\ExtensionChange;
use App\Engine\Updates\Enums\UpdateResult;
use App\Engine\Updates\Events\UpdateChanged;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Raises once that an install is done or failed, when the updater reports it.
 */
final readonly class AnnounceEndedInstall
{
    /**
     * How long it is remembered that one end was announced.
     */
    private const int REMEMBERED_SECONDS = 604_800;

    public function __construct(
        private UpdateFolder $folder,
        private Repository $cache,
        private Dispatcher $events,
    ) {}

    /**
     * Announces each ended install of an extension once.
     */
    public function handle(UpdateChanged $changed): void
    {
        foreach ($this->folder->extensionRun()->filter($this->isEndedInstall(...)) as $run) {
            $finished = $run->finished->map(static fn ($at): int => $at->getTimestamp())->getOrElse(0);

            if ($this->cache->add("extensions.ended.{$run->id}.{$finished}", true, self::REMEMBERED_SECONDS)) {
                $this->announce($run);
            }
        }
    }

    /**
     * Whether the run is an install that ended by itself; one the user stopped is not told.
     */
    private function isEndedInstall(ExtensionRun $run): bool
    {
        $isEnded = $run->result->filter(static fn (UpdateResult $result): bool => ! $result->is(UpdateResult::Running));

        return $run->change->is(ExtensionChange::Install) && $isEnded->isDefined() && ! $run->wasStoppedWithAllBack();
    }

    /**
     * Raises that the run's install ended, when an actor approved its version.
     */
    private function announce(ExtensionRun $run): void
    {
        $version = ExtensionVersion::query()->with('extension')->whereKey($run->id)->first();

        if (! $version instanceof ExtensionVersion || $version->approved_by_actor_id === null) {
            return;
        }

        $this->events->dispatch(new ExtensionInstallEnded(
            $version->extension_id,
            $version->id,
            $version->extension->title->getOrElse($version->extension->package),
            ! $run->hasFailed(),
            $version->approved_by_actor_id,
        ));
    }
}
