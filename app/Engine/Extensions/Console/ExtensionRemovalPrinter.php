<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Extensions\Commands\HandOverExtensionRemoval\HandOverExtensionRemovalCommand;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Override;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints, for the host updater, what an owner approved to be taken away: lines that begin with @.
 */
final class ExtensionRemovalPrinter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:extension-removal {extension} {change}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_removal_printer.description'));
    }

    /**
     * Prints the removal, or says why it refuses.
     */
    public function handle(CommandBus $commands): int
    {
        $extensionId = (string) $this->argument('extension');

        $changeId = (string) $this->argument('change');

        try {
            $handed = $commands->dispatch(
                new HandOverExtensionRemovalCommand($extensionId, $changeId, CarbonImmutable::now()),
            );
        } catch (DomainRefusal $refused) {
            $this->error($refused->getMessage());

            return self::FAILURE;
        }

        $values = [
            'package' => $handed->package,
            'key' => $handed->key,
            'data' => $handed->deletesData ? 'delete' : 'keep',
            'backup' => $handed->backsUp ? 'yes' : 'no',
        ];

        foreach ($values as $name => $value) {
            $this->output->writeln("@{$name}\t{$value}", OutputInterface::OUTPUT_RAW);
        }

        return self::SUCCESS;
    }
}
