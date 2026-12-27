<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use App\Engine\Domains\Concerns\ComparesSelf;
use Tests\Support\ScreenWalk\ScreenMove;
use Tests\Support\ScreenWalk\WalkedScreen;

/**
 * A machine the installer is walked on, each with the fault it holds; the first is the one with none.
 */
enum InstallerWorld: string
{
    use ComparesSelf;

    /**
     * How many times a walk goes on from one screen before it takes the way out.
     */
    private const int MOST_VISITS = 4;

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
    case ClusterReady = 'cluster ready';
    case ClusterMissing = 'no cluster';
    case DomainElsewhere = 'domain leads elsewhere';

    /**
     * Gives the machine this world's fault.
     */
    public function prepare(InstallerMachine $machine): void
    {
        match ($this) {
            self::DockerReady, self::ClusterReady => $machine,
            self::DockerMissing => $machine->removeDocker(),
            self::DockerInstallFails => $machine->removeDocker()->failDockerInstall(),
            self::DockerStopped => $machine->stopDocker(),
            self::DockerRefusesUser => $machine->refuseUser(),
            self::FolderInUse => $machine->fillDefaultFolder(),
            self::PortTaken => $machine->takePortForAddress(),
            self::BuildFails => $machine->failOnce('build-failed', 'compose build', 'compose build'),
            self::MigrationFails => $machine->failOnce(
                'migration-failed',
                'compose run --rm app php artisan migrate --force',
                'compose exec -T app php artisan migrate --force',
            ),
            self::FinishedInstall => $machine->installBefore()->addAgentWork(),
            self::UnfinishedInstall => $machine->installBefore(cutAt: 'compose up -d --wait postgres'),
            self::ClusterMissing => $machine->removeCluster(),
            self::DomainElsewhere => $machine->pointDomainsElsewhere(),
            self::DownloadFails => $machine->setEnvironment('JOURNAL_BRANCH', 'no-such-version'),
        };
    }

    /**
     * The screens the world is there for: its walks take every move of these, and pass the others.
     *
     * @return list<string>
     */
    public function screens(): array
    {
        return match ($this) {
            self::DockerReady => [
                'install-requirements',
                'install-where',
                'install-sharing',
                'install-location',
                'install-progress',
                'install-ready',
            ],
            self::DockerMissing => [
                'install',
                'install-docker',
                'install-guide',
                'install-permission',
                'wait-for-docker',
            ],
            self::DockerStopped => ['start-docker'],
            self::DockerRefusesUser => ['docker-access'],
            self::FolderInUse => ['install-folder-in-use'],
            self::BuildFails => ['install-failure'],
            self::FinishedInstall => ['install-existing', 'install-replace', 'install-review'],
            self::UnfinishedInstall => ['install-unfinished', 'install-start-over'],
            self::ClusterReady => ['install-cluster', 'install-reach', 'install-domain', 'install-cluster-progress'],
            self::DomainElsewhere => ['install-domain-check'],
            self::DockerInstallFails,
            self::PortTaken,
            self::MigrationFails,
            self::DownloadFails,
            self::ClusterMissing => [],
        };
    }

    /**
     * The move on a screen the world's walks only pass: the one that goes on, and the way out once the screen keeps coming
     * back; none on a screen the world is there for.
     */
    public function passingMove(WalkedScreen $screen, int $visit): ScreenMove|null
    {
        return match (true) {
            in_array($screen->key, $this->screens(), true) => null,
            $visit > self::MOST_VISITS => $screen->exitMove(),
            $this->usesCluster() && $screen->key === 'install-where' => $screen->move('item:cluster'),
            $this->is(self::DomainElsewhere) && $screen->key === 'install-reach' => $screen->move('item:proxy'),
            default => $screen->defaultMove(),
        };
    }

    /**
     * Whether its walks put the journal in a cluster.
     */
    private function usesCluster(): bool
    {
        return $this->isOneOf(self::ClusterReady, self::DomainElsewhere);
    }
}
