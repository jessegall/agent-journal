<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Engine\Publishing\Dto\AgentFile as PublishedAgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use App\Engine\Publishing\Models\AgentPublication;
use ErrorException;

/**
 * Builds the files an agent gets now, writes them as a version beside its earlier ones, and points its next turn at the
 * version its publication has in use.
 */
final readonly class AgentFileInstaller
{
    public function __construct(
        private AgentFileGatherer $gatherer,
        private CommandBus $commands,
        private FilePublisher $publisher,
        private AutomaticPublishing $automatic,
    ) {}

    /**
     * The folder with the files an agent that starts gets: those of now for one that has none yet, else its version in
     * use, brought up to date with the journal's own texts, and with all changes while they publish by themselves.
     */
    public function folderInUseOf(Actor $agent): string
    {
        $publication = AgentPublication::query()->forActor($agent->actorId())->option();

        foreach ($publication->filter(self::hasVersionInUse(...)) as $inUse) {
            $this->updateVersion($agent, $inUse);

            return $this->publisher->folderOf($agent->actorId());
        }

        return $this->install($agent, $publication->map(self::requestNumberOf(...))->getOrElse(0));
    }

    /**
     * Installs the agent's files for the delivery of that number and gives the folder its container mounts.
     */
    public function install(Actor $agent, int $requestNumber, PublicationMode $mode = PublicationMode::ByHand): string
    {
        $files = $this->gatherer->filesFor(PublicationRequest::inMode($agent, $mode));

        return $this->installFiles($agent, $requestNumber, $mode, $files);
    }

    /**
     * Brings the files of an agent up to date, as at a start; nothing for one without a version in use.
     */
    public function update(Actor $agent): void
    {
        foreach (AgentPublication::query()->forActor($agent->actorId())->inUse()->option() as $inUse) {
            $this->updateVersion($agent, $inUse);
        }
    }

    /**
     * Records why the delivery of that number failed; the agent keeps the version it used.
     */
    public function recordFailure(string $actorId, int $requestNumber, PublicationRefused|ErrorException $failure): void
    {
        $data = UpdateAgentPublicationData::new($requestNumber, $failure->getMessage());

        $this->commands->dispatch(new UpdateAgentPublicationCommand($actorId, $data));
    }

    /**
     * Installs the changes that were published by themselves while the agent did not run, or only what an update of the
     * journal ships while changes wait to be published; nothing when there are none, or while somebody writes.
     */
    private function updateVersion(Actor $agent, AgentPublication $inUse): void
    {
        if ($this->automatic->isOn() && ! $this->automatic->reachesStartingAgents()) {
            return;
        }

        $mode = PublicationMode::Automatically;

        try {
            if ($this->automatic->isOn()) {
                $files = $this->gatherer->filesFor(PublicationRequest::inMode($agent, $mode));
            } else {
                $files = $this->gatherer->filesAfterUpdate($agent, $this->filesInUseOf($inUse));
            }

            if (! $inUse->isUsing(CreatePublicationVersionData::new($files)->digest())) {
                $this->installFiles($agent, $inUse->requested_number, $mode, $files);
            }
        } catch (PublicationRefused|ErrorException $failure) {
            $this->recordFailure($agent->actorId(), $inUse->requested_number, $failure);
        }
    }

    /**
     * The files of the publication's version in use, with their texts.
     *
     * @param  AgentPublication  $inUse
     * @return list<AgentFile>
     */
    private function filesInUseOf(AgentPublication $inUse): array
    {
        $files = [];

        foreach ($inUse->filesInUse() as $published) {
            $path = PublicationPath::fromKey($published->destination);

            foreach ($this->publisher->read(
                $inUse->actor_id,
                $inUse->selected_digest->get(),
                $path->relative,
            ) as $text) {
                $files[] = PublishedAgentFile::of($path, $text, PublicationMode::Automatically);
            }
        }

        return $files;
    }

    /**
     * Writes the files as a version of the agent, puts the chosen version in use and gives the agent's folder.
     *
     * @param  Actor  $agent
     * @param  int  $requestNumber
     * @param  PublicationMode  $mode
     * @param  list<AgentFile>  $files
     * @return string
     */
    private function installFiles(Actor $agent, int $requestNumber, PublicationMode $mode, array $files): string
    {
        $data = CreatePublicationVersionData::new($files);

        $this->publisher->write($agent->actorId(), $data->digest(), $files);

        $command = new CreatePublicationVersionCommand($agent->actorId(), $requestNumber, $data, $mode);

        $this->commands->dispatch($command);

        // A delivery that chose another version meanwhile is seen by the second look, so the newest choice always wins.
        do {
            $selected = $this->selectChosenVersion($agent->actorId());
        } while (! $selected->isSameAs($this->chosenDigestOf($agent->actorId())));

        return $this->publisher->folderOf($agent->actorId());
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
        $chosen = $this->chosenDigestOf($actorId);

        foreach ($chosen as $digest) {
            $this->publisher->select($actorId, $digest);
        }

        return $chosen;
    }

    /**
     * The digest of the version the agent's publication holds as chosen now; none before any was chosen.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function chosenDigestOf(string $actorId): Option
    {
        $publication = AgentPublication::query()->forActor($actorId)->option();

        return $publication->flatMap(static fn (AgentPublication $found): Option => $found->selectedDigest());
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
