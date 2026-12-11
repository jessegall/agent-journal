<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

#[Unguarded]
final class UnguardedModel extends Model {}
