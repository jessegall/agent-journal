<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Exceptions\ModuleInstallRefused;
use App\Connections\Integrations\GithubModules;
use App\Connections\Integrations\ModuleInstaller;
use App\Connections\Integrations\ModuleSnapshot;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Connections\Integrations\Values\ModuleOrigin;
use App\Files\Contracts\Files;
use App\Values\FilePath;

/**
 * The install and update commands' shared work: read the source, show the candidate, publish it, and restart the
 * workers in the ordinary way so they read the new registry.
 */
trait InstallsIntegrationModules
{
    private function publishModule(
        Files $files,
        ModuleInstaller $installer,
        GithubModules $github,
        string $source,
        bool $isUpdate,
    ): int {
        $publish = function (FilePath $folder, ModuleOrigin|null $origin) use ($installer, $isUpdate): int {
            $installer->resolved($folder, function (ModuleSnapshot $snapshot, ModuleOrigin|null $code): void {
                foreach ($snapshot->description() as $line) {
                    $this->line($line);
                }

                if ($code !== null) {
                    $this->line("Code from {$code->location} at {$code->revision}");
                }
            });

            $approved = $this->option('approve-manifest') === null
                ? null
                : new ModuleDigests((string) $this->option('approve-manifest'), (string) $this->option('approve-code'));

            $receipt = $isUpdate
                ? $installer->update($folder, $origin, $approved)
                : $installer->install($folder, $origin, $approved);

            $this->info("Installed {$receipt->key} at {$receipt->origin->revision} in {$receipt->release}.");
            $this->call('queue:restart');

            return self::SUCCESS;
        };

        try {
            if (GithubModules::isGithub($source)) {
                return $github->fetched($source, (string) $this->option('ref'), $publish);
            }

            return $publish($files->filePathOf(str_starts_with($source, '/') ? $source : base_path($source)), null);
        } catch (IntegrationRefused|ModuleInstallRefused $refusal) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }
    }
}
