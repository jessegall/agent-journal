<?php

declare(strict_types=1);

namespace App\Engine\Installers\Console;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Installers\Contracts\GivenFolderInstaller;
use Illuminate\Console\Command;
use Override;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints the script that links a folder the owner gave, for the folder access script to run in that folder.
 */
final class GivenFolderScriptPrinter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:folder-link-script {grant}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.installers.console.given_folder_script_printer.description'));
    }

    /**
     * Prints the script, or nothing when there is no folder to link.
     */
    public function handle(Journal $journal): int
    {
        $grantId = (string) $this->argument('grant');

        foreach ($journal->extensions()->implementing(GivenFolderInstaller::class)->make() as $installer) {
            foreach ($installer->scriptForGrant($grantId) as $script) {
                $this->output->write($script, false, OutputInterface::OUTPUT_RAW);
            }
        }

        return self::SUCCESS;
    }
}
