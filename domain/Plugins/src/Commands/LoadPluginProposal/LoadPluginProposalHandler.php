<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\LoadPluginProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\ReleaseStager;
use Domain\Plugins\Support\StagedPluginFiles;
use Generator;
use Override;

/**
 * Loads the plugin, or ends the proposal when that fails.
 *
 * @implements StagesData<LoadPluginProposalCommand>
 */
#[Handles(LoadPluginProposalCommand::class)]
final readonly class LoadPluginProposalHandler extends CommandHandler implements StagesData
{
    public function __construct(private ReleaseStager $stager, private ActorResolver $actors) {}

    /**
     * The files of the source, fetched before the transaction.
     *
     * @param  LoadPluginProposalCommand  $command
     * @return StagedPluginFiles
     */
    #[Override]
    public function stagedFor(Command $command): StagedPluginFiles
    {
        $actor = $this->actors->actorOf($command->authenticatedActorId);

        return $this->stager->filesForOwner($actor, fn (): Option => $this->sourceOf($command));
    }

    /**
     * The source of the waiting proposal.
     *
     * @param  LoadPluginProposalCommand  $command
     * @return Option<StagePluginReleaseData>
     */
    private function sourceOf(LoadPluginProposalCommand $command): Option
    {
        return PluginProposal::findById($command->proposalId)
            ->map(static fn (PluginProposal $proposal): StagePluginReleaseData => $proposal->sourceToLoad());
    }

    /**
     * Stages the plugin for an owner of the journal; nothing of it is on yet.
     *
     * @param  PluginProposal  $proposal
     * @param  Actor  $actor
     * @param  StagedPluginFiles  $files
     * @return Generator<int, UndockProposal, mixed, PluginProposal>
     */
    public function handle(PluginProposal $proposal, Actor $actor, StagedPluginFiles $files): Generator
    {
        $proposal->sourceToLoad();

        try {
            $release = $this->stager->record($files, $actor);
        } catch (PluginRefused $refused) {
            $proposal->fail($refused);

            yield new UndockProposal($proposal->id);

            return $proposal;
        }

        $proposal->keepRelease($release);

        return $proposal;
    }
}
