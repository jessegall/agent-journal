<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Shades\Scripting;

use Domain\Scripts\Contracts\ScriptTrigger;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Commands\DimLampCommand;

abstract class DimLampTrigger implements ScriptTrigger
{
    public function source(): string
    {
        return DimLampCommand::class;
    }
}
