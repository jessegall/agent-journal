<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiCommands\Domain\Lamps;

use PhpOption\Option;
use Tests\Fixtures\RefactorTools\ApiCommands\Domain\Lamps\Commands\LightLampCommand;
final readonly class LampsApi
{
    public function lampCount(): int
    {
        return 0;
    }
    /**
     * The LightLampCommand for a caller to yield in its own batch.
     *
     * @param  Option<string>  $colour
     * @return LightLampCommand
     */
    public function lightLampCommand(string $lampId, Option $colour): LightLampCommand
    {
        return new LightLampCommand($lampId, $colour);
    }
}
