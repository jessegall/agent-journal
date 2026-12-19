<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelChangeCaller;

use Tests\Fixtures\ModelChangeCaller\Models\Lamp;

final class LampService
{
    public function dim(Lamp $lamp): void
    {
        if (! $lamp->isDim()) {
            $lamp->dim();
        }
    }

    public function add(): Lamp
    {
        return Lamp::create();
    }
}
