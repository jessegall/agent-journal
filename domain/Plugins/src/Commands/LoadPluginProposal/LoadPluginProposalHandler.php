<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\LoadPluginProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\ReleaseStager;
use Generator;

/**
 * Loads the plugin, or ends the proposal when that fails.
 */
#[Handles(LoadPluginProposalCommand::class)]
final readonly class LoadPluginProposalHandler extends CommandHandler
{
    public function __construct(private ReleaseStager $stager) {}

    /**
     * Stages the plugin for an owner of the journal; nothing of it is on yet.
     *
     * @param  PluginProposal  $proposal
     * @param  Actor  $actor
     * @return Generator<int, UndockProposal, mixed, PluginProposal>
     */
    public function handle(PluginProposal $proposal, Actor $actor): Generator
    {
        OwnerOnly::assert($actor);

        $source = $proposal->sourceToLoad();

        try {
            $release = $this->stager->stage($source, $actor);
        } catch (PluginRefused $refused) {
            $proposal->fail($refused);

            yield new UndockProposal($proposal->id);

            return $proposal;
        }

        $proposal->keepRelease($release);

        return $proposal;
    }
}
