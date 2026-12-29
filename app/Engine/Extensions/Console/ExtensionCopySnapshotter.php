<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Extensions\Trial\CopyReader;
use App\Engine\Extensions\Trial\SilentQueues;
use App\Engine\Sessions\Models\Support\HookDatabaseUser;
use Illuminate\Console\Command;
use Override;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints what a copy of the database holds before an extension migrates it. It runs in the image without the extension.
 */
final class ExtensionCopySnapshotter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:snapshot-extension-copy';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_copy_snapshotter.description'));
    }

    /**
     * Renews the user for hooks, as every migration does, and prints the snapshot.
     */
    public function handle(SilentQueues $queues, HookDatabaseUser $hookUser, CopyReader $copy): int
    {
        $queues->silence();

        $hookUser->renew();

        $this->output->writeln($copy->snapshot()->encode(), OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
