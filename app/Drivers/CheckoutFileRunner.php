<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dtos\CheckoutFileOutput;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\ShortLivedContainerRunner;

/**
 * Runs the checkout-files script in a short-lived container, as the agent's user, and gives what it printed.
 */
final readonly class CheckoutFileRunner
{
    private const string IMAGE = 'journal-checkout-files';

    private const string DOCKERFILE = 'app/Drivers/resources/checkout-files/Dockerfile';

    /**
     * Where the container sees the agent's folder.
     */
    public const string CHECKOUT_FOLDER = '/checkout';

    private const int SECONDS_LIMIT = 60;

    public function __construct(private DockerService $docker, private ShortLivedContainerRunner $containers) {}

    /**
     * What the script printed with these values, seeing the agent's folder and the other mounts.
     *
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $environment
     * @return CheckoutFileOutput
     */
    public function run(array $mounts, array $environment): CheckoutFileOutput
    {
        return $this->containers->run(self::IMAGE, self::DOCKERFILE, [
            'CHECKOUT' => self::CHECKOUT_FOLDER,
            ...$environment,
        ], $mounts, $this->outputOf(...));
    }

    /**
     * What the container printed once it ended.
     */
    private function outputOf(Container $container): CheckoutFileOutput
    {
        $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        return CheckoutFileOutput::fromPrinted($this->docker->outputOf($container->id));
    }
}
