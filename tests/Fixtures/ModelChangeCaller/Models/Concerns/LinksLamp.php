<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelChangeCaller\Models\Concerns;

use Tests\Fixtures\ModelChangeCaller\Models\Lamp;

trait LinksLamp
{
    public function assignLamp(Lamp $lamp): void
    {
        $this->lamp()->associate($lamp);
    }
}
