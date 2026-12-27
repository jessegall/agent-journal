<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordProjectBundle;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Jobs\PlaceReturnedBundle;
use Domain\Projects\Models\ProjectBundle;
use Generator;

/**
 * Saves the result of preparing the bundle on its source.
 */
#[Handles(RecordProjectBundleCommand::class)]
final readonly class RecordProjectBundleHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Stores the result and sends the branch to its server repository when appropriate.
     *
     * @param  RecordProjectBundleCommand  $command
     * @param  ProjectBundle  $bundle
     * @return Generator<int, PlaceReturnedBundle, mixed, ProjectBundle>
     */
    public function handle(RecordProjectBundleCommand $command, ProjectBundle $bundle): Generator
    {
        $before = $bundle->status;

        $bundle->recordPack($command->packed);

        if ($before->isNot($bundle->status) && $this->returnsToServer($bundle)) {
            yield new PlaceReturnedBundle($bundle->project_id, $bundle->id);
        }

        return $bundle;
    }

    /**
     * Whether the prepared bundle belongs to a run whose files are on this server.
     */
    private function returnsToServer(ProjectBundle $bundle): bool
    {
        if ($bundle->status->isNot(BundleStatus::Ready)) {
            return false;
        }

        if ($bundle->source->is(BundleSource::ProjectReturn)) {
            return true;
        }

        if ($bundle->source->isNot(BundleSource::Machine)) {
            return false;
        }

        foreach ($this->runs->findById($bundle->reader_run_id) as $reader) {
            return $reader->type->isNot(DriverRunType::Terminal);
        }

        return false;
    }
}
