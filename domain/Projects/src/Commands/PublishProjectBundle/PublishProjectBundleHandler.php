<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\PublishProjectBundle;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Projects\Dto\ReturnedBundle;
use Domain\Projects\Jobs\ForgetBundleFiles;
use Domain\Projects\Models\ProjectBundle;
use Generator;

/**
 * Records receipt of the verified branch from the run assigned to get it.
 */
#[Handles(PublishProjectBundleCommand::class)]
final readonly class PublishProjectBundleHandler extends CommandHandler
{
    /**
     * Whether the reported commit is the one returned to this run.
     *
     * @param  PublishProjectBundleCommand  $command
     * @param  ProjectBundle  $bundle
     * @return Generator<int, ForgetBundleFiles, mixed, bool>
     */
    public function handle(PublishProjectBundleCommand $command, ProjectBundle $bundle): Generator
    {
        $commit = Option::ensure($command->commit);
        $receipt = new ReturnedBundle($command->runId, $commit, $command->digest);

        if ($bundle->hasPrivateFiles()) {
            $received = $bundle->completePrivateFiles($receipt);

            if ($received) {
                yield new ForgetBundleFiles($bundle->project_id, $bundle->id);
            }

            return $received;
        }

        $published = $bundle->publish($receipt);

        if ($published) {
            yield new ForgetBundleFiles($bundle->project_id, $bundle->id);
        }

        return $published;
    }
}
