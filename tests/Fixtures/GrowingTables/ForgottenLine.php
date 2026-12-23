<?php

declare(strict_types=1);

namespace Tests\Fixtures\GrowingTables;

use App\Engine\Pruning\Contracts\Prunable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('forgotten_lines')]
abstract class ForgottenLine extends Model implements Prunable {}
