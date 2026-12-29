<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\ReleaseStager;
use Domain\Plugins\Support\StagedPluginFiles;
use Override;

/**
 * Stages a release for an owner of the journal.
 *
 * @implements StagesData<StagePluginReleaseCommand>
 */
#[Handles(StagePluginReleaseCommand::class)]
final readonly class StagePluginReleaseHandler extends CommandHandler implements StagesData
{
    public function __construct(private ReleaseStager $stager, private ActorResolver $actors) {}

    /**
     * The files of the source, fetched before the transaction.
     *
     * @param  StagePluginReleaseCommand  $command
     * @return StagedPluginFiles
     */
    #[Override]
    public function stagedFor(Command $command): StagedPluginFiles
    {
        $actor = $this->actors->actorOf($command->authenticatedActorId);

        return $this->stager->filesForOwner($actor, fn (): Option => $this->sourceOf($command));
    }

    /**
     * The source an owner stages.
     *
     * @param  StagePluginReleaseCommand  $command
     * @return Option<StagePluginReleaseData>
     */
    private function sourceOf(StagePluginReleaseCommand $command): Option
    {
        return new Some($command->data);
    }

    /**
     * Records the release of the source, or the newer one an update check found.
     *
     * @param  StagePluginReleaseCommand  $command
     * @param  Actor  $actor
     * @param  StagedPluginFiles  $files
     * @return PluginRelease
     */
    public function handle(StagePluginReleaseCommand $command, Actor $actor, StagedPluginFiles $files): PluginRelease
    {
        return $this->stager->record($files, $actor, $command->update);
    }
}
