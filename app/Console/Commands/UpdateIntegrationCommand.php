<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Connections\Integrations\GithubModules;
use App\Connections\Integrations\ModuleInstaller;
use App\Files\Contracts\Files;
use Illuminate\Console\Command;

/**
 * Updates an installed integration module from its GitHub repository at another ref, or from a local folder; a
 * refused or failed update leaves the active release as it was.
 */
final class UpdateIntegrationCommand extends Command
{
    use InstallsIntegrationModules;

    protected $signature = 'integration:update {key : The installed module}
        {source? : A local module folder; the module\'s own GitHub repository when left out}
        {--ref=HEAD : The branch, tag or commit to fetch from GitHub}
        {--approve-manifest= : The manifest digest you approve}
        {--approve-code= : The code digest you approve}';

    protected $description = 'Update an installed integration module';

    public function handle(Files $files, ModuleInstaller $installer, GithubModules $github): int
    {
        $installed = $installer->index()[(string) $this->argument('key')] ?? null;
        $source = $this->argument('source') ?? $installed?->origin->location;

        if (! is_string($source)) {
            $this->error('No installed module has that key; name its source to install it.');

            return self::FAILURE;
        }

        return $this->publishModule($files, $installer, $github, $source, isUpdate: true);
    }
}
