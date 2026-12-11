<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Models;

use Illuminate\Database\Eloquent\Model;

final class EmptyGuardedPropertyModel extends Model
{
    protected $guarded = [];
}
