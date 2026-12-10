<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models\ModelConvention\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name'])]
final class InheritedPropertyModel extends FillableBaseModel {}
