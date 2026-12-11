<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Guarded(['*'])]
final class ClosedPivot extends Pivot {}
