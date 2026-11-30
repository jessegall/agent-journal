<?php

declare(strict_types=1);

namespace App\Web\Concerns;

use App\Web\Creation\SurfaceContext;
use App\Web\Declarations\ComponentSlot;

trait WithoutSlotInput
{
    final public function validate(SurfaceContext $context, ComponentSlot $slot): null
    {
        return null;
    }
}
