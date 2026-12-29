<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Starts commands in the background for the actor whose run works, without a program behind them.
 */
trait StartsProcesses
{
    /**
     * A process of the type in the background, which starts at once.
     */
    private function startProcess(ProcessType $type): ProcessResource
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('refusalFor')->andReturn(None::create());
        $launcher->shouldReceive('outputOf')->andReturn(None::create());
        $launcher->shouldReceive('usedSecondsOf')->andReturn(None::create());

        $launcher->shouldReceive('start')->andReturnTrue();

        $data = CreateBackgroundProcessData::new('shop', 'npm start', $type);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }
}
