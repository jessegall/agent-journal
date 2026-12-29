<?php

declare(strict_types=1);

namespace Domain\Machines\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Machines;
use Domain\Machines\Dto\MachineReport;
use Domain\Machines\MachineFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use SensitiveParameter;

/**
 * The machines as other domains reach them.
 *
 * @extends ResourceApi<MachineContract, MachineFilters>
 */
#[Scoped]
#[Bind(Machines\MachinesApi::class)]
interface MachinesApi extends ResourceApi
{
    /**
     * Records what the machine with this key says about itself.
     *
     * @param  string  $machineId
     * @param  string  $key
     * @param  string  $workerId
     * @param  list<string>  $drivers
     * @param  int  $memoryMegabytes
     * @param  int  $freeMemoryMegabytes
     * @param  int  $freeDiskMegabytes
     * @param  Option<int>  $agentsAtOnce
     * @return MachineReport
     */
    public function report(
        string $machineId,
        #[SensitiveParameter] string $key,
        string $workerId,
        array $drivers,
        int $memoryMegabytes,
        int $freeMemoryMegabytes,
        int $freeDiskMegabytes,
        Option $agentsAtOnce = new None(),
    ): MachineReport;
}
