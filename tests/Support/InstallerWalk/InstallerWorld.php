<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A machine the installer is walked on, each with the fault it holds; the first is the one with none.
 */
enum InstallerWorld: string
{
    use ComparesSelf;

    case DockerReady = 'Docker ready';
    case DockerMissing = 'Docker missing';
    case DockerInstallFails = 'Docker fails to install';
    case DockerStopped = 'Docker stopped';
    case DockerRefusesUser = 'Docker refuses the user';
    case FolderInUse = 'folder holding other files';
    case PortTaken = 'port taken';
    case BuildFails = 'build fails once';
    case MigrationFails = 'migration fails once';
    case FinishedInstall = 'rerun over a finished install';
    case UnfinishedInstall = 'rerun over an unfinished install';
    case DownloadFails = 'download fails';
    case ClusterMissing = 'no cluster';

    /**
     * Gives the machine this world's fault.
     */
    public function prepare(InstallerMachine $machine): void
    {
        match ($this) {
            self::DockerReady => $machine,
            self::DockerMissing => $machine->removeDocker(),
            self::DockerInstallFails => $machine->removeDocker()->failDockerInstall(),
            self::DockerStopped => $machine->stopDocker(),
            self::DockerRefusesUser => $machine->refuseUser(),
            self::FolderInUse => $machine->fillDefaultFolder(),
            self::PortTaken => $machine->takePortForAddress(),
            self::BuildFails => $machine->failOnce('build-failed', 'compose build web', 'compose build'),
            self::MigrationFails => $machine->failOnce(
                'migration-failed',
                'compose run --rm app php artisan migrate --force',
                'compose exec -T app php artisan migrate --force',
            ),
            self::FinishedInstall => $machine->installBefore()->addAgentWork(),
            self::UnfinishedInstall => $machine->installBefore(cutAt: 'compose up -d --wait postgres'),
            self::ClusterMissing => $machine->removeCluster(),
            self::DownloadFails => $machine->setEnvironment('JOURNAL_BRANCH', 'no-such-version'),
        };
    }
}
