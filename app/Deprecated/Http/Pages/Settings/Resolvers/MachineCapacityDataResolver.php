<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Psr\Log\LoggerInterface;

/**
 * @extends PageDataResolver<MachineCapacityData|null>
 */
#[Scoped]
final class MachineCapacityDataResolver extends PageDataResolver
{
    public function __construct(private readonly DockerService $docker, private readonly LoggerInterface $logger) {}

    protected function resolveValue(): MachineCapacityData|null
    {
        try {
            return $this->docker->machineCapacity();
        } catch (ConnectionException|RequestException $failure) {
            $this->logger->notice('Docker did not report capacity.', ['exception' => $failure]);

            return null;
        }
    }
}
