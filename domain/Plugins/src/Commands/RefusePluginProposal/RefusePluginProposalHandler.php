<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RefusePluginProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\DeletePlugin\DeletePluginCommand;
use Domain\Plugins\Jobs\DeletePluginFiles;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\OwnerOnly;
use Generator;

/**
 * Refuses the proposal, and removes the release that came with it.
 */
#[Handles(RefusePluginProposalCommand::class)]
final readonly class RefusePluginProposalHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * A release somebody staged before the proposal stays, and so does one another proposal waits with.
     *
     * @param  PluginProposal  $proposal
     * @param  Actor  $actor
     * @return Generator<int, DeletePluginFiles|UndockProposal, mixed, PluginProposal>
     */
    public function handle(PluginProposal $proposal, Actor $actor): Generator
    {
        OwnerOnly::assert($actor);

        $proposal->refuse();

        yield new UndockProposal($proposal->id);

        foreach ($proposal->releaseToRemove() as $release) {
            $digest = $release->digest;

            if ($release->root->releases()->count() === 1) {
                $this->commands->dispatch(new DeletePluginCommand($release->plugin_id));

                continue;
            }

            $release->remove();

            yield new DeletePluginFiles([$digest], [], []);
        }

        return $proposal;
    }
}
