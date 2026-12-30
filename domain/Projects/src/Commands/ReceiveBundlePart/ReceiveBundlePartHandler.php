<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReceiveBundlePart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Support\BundleFiles;
use Domain\Projects\Support\PrivateBundleFiles;

/**
 * Writes a bundle part after the source and file facts agree with the reserved bundle.
 */
#[Handles(ReceiveBundlePartCommand::class)]
final readonly class ReceiveBundlePartHandler extends CommandHandler
{
    public function __construct(private BundleFiles $files, private DriverRunStore $runs) {}

    /**
     * Whether the reserved sender supplied the checked part or already sent the same bytes.
     */
    public function handle(ReceiveBundlePartCommand $command, ProjectBundle $bundle): bool
    {
        if ($bundle->hasPrivateFiles() && $command->manifest->bytes > PrivateBundleFiles::MAX_BYTES) {
            return false;
        }

        foreach ($this->runs->findById($command->runId) as $run) {
            if (! $bundle->canReceive($run, $command->manifest)) {
                return false;
            }

            $folder = $this->files->openFolder($bundle->project_id, $bundle->id);

            $received = $this->files->receive(
                $folder,
                $command->manifest,
                $command->part,
                $command->digest,
                $command->bytes,
            );

            if ($received) {
                $bundle->recordManifest($command->manifest);
            }

            return $received;
        }

        return false;
    }
}
