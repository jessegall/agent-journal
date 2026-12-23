<?php

declare(strict_types=1);

namespace Tests\Fixtures\GrowingTables;

use App\Engine\Pruning\Contracts\Prunable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('pruned_lines')]
abstract class PrunedLine extends Model implements Prunable {}
