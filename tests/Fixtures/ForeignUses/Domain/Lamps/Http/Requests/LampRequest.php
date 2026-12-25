<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Lamps\Http\Requests;

use Tests\Fixtures\ForeignUses\Domain\Lamps\Models\Lamp;

final class LampRequest
{
    public function recordId(): string
    {
        return 'lamp-1';
    }

    public function place(): string
    {
        return 'lamp:lamp-1';
    }

    public function record(): Lamp
    {
        return new Lamp();
    }
}
