<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Docker\Contracts\Docker;
use App\Docker\Values\Container;
use App\Docker\Values\ContainerStart;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Values\AgentRun;
use Illuminate\Container\Attributes\Config;
use SensitiveParameter;

/**
 * Starts an agent in a container of its driver's image: the driver's command and environment, and the journal's
 * address and the agent's token, with which its hooks and MCP calls reach the journal.
 */
final readonly class AgentContainerService
{
    /**
     * The host name the journal has inside an agent's container.
     */
    public const string JOURNAL_HOST = 'journal';

    public const string JOURNAL_URL = 'http://'.self::JOURNAL_HOST.':8000';

    public function __construct(
        private Docker $docker,
        private AgentImageService $images,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * Builds the driver's image when it changed, and starts the agent's container under the name.
     */
    public function start(
        AgentDriver $driver,
        AgentRun $run,
        string $name,
        #[SensitiveParameter]
        string $journalToken,
    ): Container {
        $image = $this->images->prepare($driver);
        $this->docker->buildImage($image);

        return $this->docker->startContainer(new ContainerStart(
            $image->name(),
            $name,
            $driver->command($run),
            [...$driver->environment($run), 'JOURNAL_URL' => self::JOURNAL_URL, 'JOURNAL_TOKEN' => $journalToken],
            [self::JOURNAL_HOST => $this->journalAddress],
        ));
    }
}
