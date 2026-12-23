<?php

declare(strict_types=1);

namespace Tests\Fixtures\GrowingTables;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('loose_lines')]
final class LooseLine extends Model {}
