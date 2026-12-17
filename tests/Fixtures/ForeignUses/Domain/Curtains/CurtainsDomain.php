<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Curtains;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\ForeignUses\Domain\Lamps\LampsDomain;

final class CurtainsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                LampsDomain::class,
            ],
        );
    }
}
