<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\ServerExtensionUpdate;
use Illuminate\Console\Command;
use Override;

/**
 * Updates an installed extension from its own repository, for an administrator on the server: no password is asked.
 */
final class ExtensionUpdater extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'extensions:update {package}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_updater.description'));
    }

    /**
     * Prints each step, and fails with the reason when the extension stays as it was.
     */
    public function handle(ServerExtensionUpdate $update, JournalOwners $owners): int
    {
        $package = (string) $this->argument('package');
        $extension = Extension::query()->forPackage($package)->whereNotNull('installed_version_id')->first();
        $owner = $owners->first();

        if ($extension === null || $owner->isEmpty()) {
            $this->error(__('core.engine.extensions.console.extension_updater.not_installed', ['name' => $package]));

            return self::FAILURE;
        }

        try {
            return $this->update($update, $extension, $owner->get());
        } catch (DomainRefusal $refusal) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Installs the newest version when there is one, and says which runs.
     */
    private function update(ServerExtensionUpdate $update, Extension $extension, Actor $owner): int
    {
        $this->line(__('core.engine.extensions.console.extension_updater.checking'));

        if (! $update->hasNewer($extension)) {
            $this->info(__('core.engine.extensions.console.extension_updater.up_to_date'));

            return self::SUCCESS;
        }

        $version = $update->fetch($extension, $owner);

        $this->showRefusals($version);

        $this->line(__('core.engine.extensions.console.extension_updater.installing', ['version' => $version->version]));

        $update->install($version, $owner);

        $this->info(__('core.engine.extensions.console.extension_updater.updated', ['version' => $version->version]));

        return self::SUCCESS;
    }

    /**
     * Names each thing that keeps the version from running here.
     */
    private function showRefusals(ExtensionVersion $version): void
    {
        foreach ($version->refusalList() as $refusal) {
            $this->warn($refusal->words());
        }
    }
}
