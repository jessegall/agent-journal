<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Models\AgentPublication;
use Illuminate\Cache\CacheManager;

/**
 * Builds the files an agent gets now, writes them as a version beside its earlier ones, and points its next turn at the
 * version its publication has in use.
 */
final readonly class AgentFileInstaller
{
    /**
     * How long one delivery may hold, and wait for, the agent's turn to put a version in use, in seconds.
     */
    private const int SELECT_LOCK_SECONDS = 10;

    public function __construct(
        private AgentFileGatherer $gatherer,
        private CommandBus $commands,
        private FilePublisher $publisher,
        private CacheManager $cache,
    ) {}

    /**
     * The folder with the version of the agent's files in use; an agent that has none yet gets the files of now.
     */
    public function folderInUseOf(Actor $agent): string
    {
        $publication = AgentPublication::query()->forActor($agent->getKey())->option();

        if ($publication->filter(self::hasVersionInUse(...))->isDefined()) {
            return $this->publisher->folderOf($agent->getKey());
        }

        return $this->install($agent, $publication->map(self::requestNumberOf(...))->getOrElse(0));
    }

    /**
     * Installs the agent's files for the delivery of that number and gives the folder its container mounts.
     */
    public function install(Actor $agent, int $requestNumber, PublicationMode $mode = PublicationMode::ByHand): string
    {
        $files = $this->gatherer->filesFor(PublicationRequest::inMode($agent, $mode));
        $data = CreatePublicationVersionData::from(['files' => PublishedFileData::collect($files)]);

        $this->publisher->write($agent->getKey(), $data->digest(), $files);

        $command = new CreatePublicationVersionCommand($agent->getKey(), $requestNumber, $data, $mode);

        $this->commands->dispatch($command);

        $lock = $this->cache->lock("publication-select:{$agent->getKey()}", self::SELECT_LOCK_SECONDS);

        $lock->block(self::SELECT_LOCK_SECONDS, fn (): Option => $this->selectChosenVersion($agent->getKey()));

        return $this->publisher->folderOf($agent->getKey());
    }

    /**
     * Puts in use the version the agent's publication holds as chosen now, which a newer delivery may have changed, and
     * gives back its digest; none before any was chosen.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function selectChosenVersion(string $actorId): Option
    {
        $publication = AgentPublication::query()->forActor($actorId)->option();
        $chosen = $publication->flatMap(static fn (AgentPublication $found): Option => $found->selectedDigest());

        foreach ($chosen as $digest) {
            $this->publisher->select($actorId, $digest);
        }

        return $chosen;
    }

    /**
     * Whether the publication has a version the agent's turns run on.
     */
    private static function hasVersionInUse(AgentPublication $publication): bool
    {
        return $publication->hasVersionInUse();
    }

    /**
     * The number of the delivery requested last.
     */
    private static function requestNumberOf(AgentPublication $publication): int
    {
        return $publication->requested_number;
    }
}
