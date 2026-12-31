<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Resources\ProcessResource;
use Tests\Engine\Fixtures\MadeUpPlaceSource;
use Tests\Engine\Fixtures\MadeUpPlacesDomain;

/**
 * Runs the made-up place and starts processes that go to its machine.
 */
trait StartsPlacedProcesses
{
    /**
     * Runs the domain of the made-up place, and gives its source.
     */
    protected function withMadeUpPlace(): MadeUpPlaceSource
    {
        $this->runDomain(MadeUpPlacesDomain::class);

        return $this->app->make(MadeUpPlaceSource::class);
    }

    /**
     * Starts a test that names the machine.
     */
    protected function startOn(string $machine, ProcessType $type = ProcessType::Test): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('tests', 'npm test', $type, machine: $machine);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }
}
