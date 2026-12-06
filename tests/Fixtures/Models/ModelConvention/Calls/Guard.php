<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Calls;

use Tests\Fixtures\Models\ModelConvention\Models\GoodModel;

final class Guard
{
    public function open(GoodModel $model): GoodModel
    {
        return $model->guard([]);
    }
}
