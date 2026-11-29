<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Connections\Integrations\GithubModules;
use App\Connections\Integrations\ModuleInstaller;
use App\Files\Contracts\Files;
use Illuminate\Console\Command;

/**
 * Installs an integration module from a local folder or a GitHub repository as an immutable snapshot, printing its
 * exact digests, the code it would run and where its credentials go; a module that runs code of its own needs both
 * digests approved.
 */
final class InstallIntegrationCommand extends Command
{
    use InstallsIntegrationModules;

    protected $signature = 'integration:install {source : A local module folder or https://github.com/<owner>/<repository>}
        {--ref=HEAD : The branch, tag or commit to fetch from GitHub}
        {--approve-manifest= : The manifest digest you approve}
        {--approve-code= : The code digest you approve}';

    protected $description = 'Install an integration module';

    public function handle(Files $files, ModuleInstaller $installer, GithubModules $github): int
    {
        return $this->publishModule($files, $installer, $github, (string) $this->argument('source'), isUpdate: false);
    }
}
