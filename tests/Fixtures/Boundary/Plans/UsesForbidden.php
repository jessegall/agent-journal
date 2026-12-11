<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Plans;

use Tests\Fixtures\Boundary\Chat\Message;
use Tests\Fixtures\Boundary\Outside\OutsideType;
use Tests\Fixtures\Boundary\PlansExtra\PlanExtra;

final class UsesForbidden
{
    /**
     * @return list<object|string>
     */
    public function forbidden(): array
    {
        return [new Message(), new OutsideType(), new PlanExtra(), 'tests\fixtures\boundary\chat\Message'];
    }
}
