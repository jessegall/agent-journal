<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Console;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Extensions\Enums\ExtensionStatus;
use App\Engine\Extensions\ExtensionStatusReader;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Resources\ExtensionResource;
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
    public function handle(ServerExtensionUpdate $update, JournalOwners $owners, ExtensionStatusReader $statuses): int
    {
        $package = (string) $this->argument('package');
        $extension = Extension::query()->forPackage($package)->whereNotNull('installed_version_id')->first();
        $owner = $owners->first();

        if ($extension === null || $owner->isEmpty()) {
            $this->error(__('core.engine.extensions.console.extension_updater.not_installed', ['name' => $package]));

            return self::FAILURE;
        }

        if ($this->isInstalling($statuses, $extension)) {
            $this->info(__('core.engine.extensions.console.extension_updater.still_installing', ['name' => $package]));

            return self::SUCCESS;
        }

        try {
            return $this->update($update, $extension->asResource(), $owner->get());
        } catch (DomainRefusal $refusal) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Installs the newest version when there is one, and prints which runs.
     */
    private function update(ServerExtensionUpdate $update, ExtensionResource $extension, Actor $owner): int
    {
        $this->line(__('core.engine.extensions.console.extension_updater.checking'));

        if (! $update->hasNewer($extension->id)) {
            $this->info(__('core.engine.extensions.console.extension_updater.up_to_date'));

            return self::SUCCESS;
        }

        $version = $update->fetch($extension->id, $owner);
        $words = ['version' => $version->version];

        foreach ($update->refusalsOf($version->id) as $refusal) {
            $this->warn($refusal);
        }

        $this->line(__('core.engine.extensions.console.extension_updater.installing', $words));
        $this->line(__('core.engine.extensions.console.extension_updater.restarting'));

        $update->install($extension->package, $version, $owner);

        $this->info(__('core.engine.extensions.console.extension_updater.updated', $words));

        return self::SUCCESS;
    }

    /**
     * Whether an install of the extension is under way, as the page of extensions shows it.
     */
    private function isInstalling(ExtensionStatusReader $statuses, Extension $extension): bool
    {
        $standings = $statuses->standingsOf([$extension], $statuses->now());

        return $standings[$extension->id]->status->is(ExtensionStatus::Installing);
    }
}
