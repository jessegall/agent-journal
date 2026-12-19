<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelChangeCaller;

use App\Engine\Bus\Attributes\Handles;
use Tests\Fixtures\ModelChangeCaller\Models\Lamp;

#[Handles(DimLampCommand::class)]
final class DimLampHandler
{
    public function handle(Lamp $lamp): Lamp
    {
        $lamp->dim();

        return $lamp;
    }
}
