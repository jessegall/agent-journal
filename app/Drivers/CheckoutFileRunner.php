<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dto\CheckoutFileOutput;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;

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

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * What the script printed with these values, seeing the agent's folder and the other mounts.
     *
     * @param  list<Mount>  $mounts
     * @param  EnvironmentVariableBag  $environment
     * @return CheckoutFileOutput
     */
    public function run(array $mounts, EnvironmentVariableBag $environment): CheckoutFileOutput
    {
        $start = ContainerStart::shortLived(
            self::IMAGE,
            $environment->with('CHECKOUT', self::CHECKOUT_FOLDER),
            $mounts,
        );

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return CheckoutFileOutput::fromPrinted($this->containers->run($container)->output);
    }
}
