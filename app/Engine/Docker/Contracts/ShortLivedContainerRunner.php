<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Option;
use Closure;

/**
 * Runs short-lived containers of an image built from its Dockerfile, and removes each once it ended.
 */
interface ShortLivedContainerRunner
{
    /**
     * How the container ended within its seconds: its exit code, none when it still ran then, its answer, the errors it
     * printed apart and whether it ran out of memory. It is removed in every case.
     */
    public function run(ShortLivedContainer $container): ContainerResult;

    /**
     * Runs a check in a container of an image Docker already holds, without network and with its logs bounded: its exit
     * code, none when it still ran at the limit; what it printed goes to the receiver, also when it timed out.
     *
     * @param  ContainerStart  $start
     * @param  int  $seconds
     * @param  Closure(string): void  $receive
     * @return Option<int>
     */
    public function probeImage(ContainerStart $start, int $seconds, Closure $receive): Option;
}
