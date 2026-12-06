<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Calls;

use Illuminate\Database\Eloquent\Model;

final class Unguard
{
    public function open(): void
    {
        Model::unguard();
    }
}
