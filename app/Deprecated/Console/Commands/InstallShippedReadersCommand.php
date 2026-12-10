<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Exceptions\ConsoleOwnerMissing;
use App\Deprecated\Console\Concerns\ParsesProjectOption;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\InstallShippedReader\InstallShippedReaderCommand;
use App\Deprecated\Shell\Dtos\ToolVersionReader;
use App\Deprecated\Shell\Rules\ShippedReaderCatalogue;
use Illuminate\Console\Command;

/**
 * Approves, as the journal's owner, the readers Core ships for the tools this folder has installed at the version
 * each was proven on, into the named project or the local one; a tool at another version is left reader_required.
 *
 * @deprecated
 */
final class InstallShippedReadersCommand extends Command
{
    use ParsesProjectOption;

    protected $signature = 'process:install-shipped-readers {--project= : The key of the project to install into, the local project when none is given}';

    protected $description = 'Approve the readers Core ships for the installed tools that match them';

    /**
     * @throws ConsoleOwnerMissing
     */
    public function handle(ConsoleOwner $owner, ShippedReaderCatalogue $readers, CommandBus $commands, CurrentProject $projects): int
    {
        return $owner->within(fn (): int => $this->installReaders($readers, $commands, $projects));
    }

    private function installReaders(ShippedReaderCatalogue $readers, CommandBus $commands, CurrentProject $projects): int
    {
        $selection = ProjectSelection::of($this->project()->id);
        $installed = $projects->within($selection, fn () => $this->installMatching($readers, $commands, $selection));

        if (! $this->hasInstalled($installed)) {
            $this->line('No installed tool matches a shipped reader.');

            return self::SUCCESS;
        }

        $this->line('Approved: '.implode(', ', $installed).'.');

        return self::SUCCESS;
    }

    /**
     * Approves each shipped reader whose tool is installed at the version it was proven on; one install failing
     * leaves the others in place.
     *
     * @return list<string>
     */
    private function installMatching(ShippedReaderCatalogue $readers, CommandBus $commands, ProjectSelection $selection): array
    {
        $installed = ToolVersionReader::forProject(base_path());
        $done = [];

        foreach ($readers->all() as $reader) {
            if (! $installed->hasInstalled($reader->versionSource, $reader->version)) {
                continue;
            }

            $root = base_path();
            $command = new InstallShippedReaderCommand($reader, $root, $selection->key());
            $installedReader = $commands->run($command)->get();

            if ($installedReader) {
                $done[] = $reader->tool;
            }
        }

        return $done;
    }

    /** @phpstan-assert-if-true !array{} $installed */
    private function hasInstalled(mixed $installed): bool
    {
        return $installed !== [];
    }
}
