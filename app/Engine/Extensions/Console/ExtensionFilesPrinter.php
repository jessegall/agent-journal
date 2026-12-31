<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Extensions\Commands\HandOverExtensionFiles\HandOverExtensionFilesCommand;
use App\Engine\Extensions\Dto\HandedOverExtension;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Override;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints the files of an approved version for the host updater: a few lines that begin with @ and name the extension,
 * then one line for each file with its path, a tab and its contents in base64.
 */
final class ExtensionFilesPrinter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:extension-files {version} {change?}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_files_printer.description'));
    }

    /**
     * Prints the version's files, or says why it refuses.
     */
    public function handle(CommandBus $commands): int
    {
        $versionId = (string) $this->argument('version');

        try {
            $handed = $commands->dispatch(
                new HandOverExtensionFilesCommand($versionId, CarbonImmutable::now(), $this->changeId()),
            );
        } catch (DomainRefusal $refused) {
            $this->error($refused->getMessage());

            return self::FAILURE;
        }

        $this->print($handed);

        return self::SUCCESS;
    }

    /**
     * The change the updater named; none for an update that takes the version along.
     *
     * @return Option<string>
     */
    private function changeId(): Option
    {
        $given = $this->argument('change');

        return Option::when(is_string($given), static fn (): string => (string) $given);
    }

    /**
     * Writes the lines of the extension, unformatted.
     */
    private function print(HandedOverExtension $handed): void
    {
        $names = [
            'package' => $handed->package,
            'key' => $handed->key,
            'domains' => implode(' ', $handed->domains),
            'commit' => $handed->commit,
            'digest' => $handed->digest,
        ];

        foreach ($names as $name => $value) {
            $this->writeLine("@{$name}\t{$value}");
        }

        foreach ($handed->files as $path => $contents) {
            $encoded = base64_encode($contents);

            $this->writeLine("{$path}\t{$encoded}");
        }
    }

    /**
     * Writes one line as it stands.
     */
    private function writeLine(string $line): void
    {
        $this->output->writeln($line, OutputInterface::OUTPUT_RAW);
    }
}
