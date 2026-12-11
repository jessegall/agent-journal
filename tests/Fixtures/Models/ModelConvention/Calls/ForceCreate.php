<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Calls;

use Tests\Fixtures\Models\ModelConvention\Models\GoodModel;

final class ForceCreate
{
    public function open(): GoodModel
    {
        return GoodModel::forceCreate(['secret' => 'x']);
    }
}
