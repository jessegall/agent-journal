<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * Runs the script that brings the files of a project from one place to another, in a container of its own.
 */
#[Scoped]
final readonly class TransferContainer
{
    /**
     * The folder in the container that holds the files of the project.
     */
    public const string TARGET_FOLDER = '/target';

    private const string IMAGE = 'journal-file-transfer';

    private const string DOCKERFILE = 'domain/Projects/resources/file-transfer/Dockerfile';

    /**
     * The name under which the container reaches the journal.
     */
    private const string JOURNAL_HOST = 'journal';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * How the script ended without a network.
     *
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    public function run(EnvironmentVariableBag $environment, array $mounts, int $secondsLimit): ContainerResult
    {
        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)->withoutNetwork();

        return $this->resultOf($start, $secondsLimit);
    }

    /**
     * How the script ended with a network and the journal within reach.
     *
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    public function runWithNetwork(
        EnvironmentVariableBag $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult {
        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)
            ->withHosts([self::JOURNAL_HOST => $this->journalAddress]);

        return $this->resultOf($start, $secondsLimit);
    }

    /**
     * How the container ended, from the image that holds the script.
     */
    private function resultOf(ContainerStart $start, int $secondsLimit): ContainerResult
    {
        $container = new ShortLivedContainer($start, $secondsLimit)->builtFrom(self::DOCKERFILE);

        return $this->containers->run($container);
    }
}
