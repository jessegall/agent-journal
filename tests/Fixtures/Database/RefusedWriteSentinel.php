<?php

declare(strict_types=1);

namespace Tests\Fixtures\Database;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('refused_write_sentinel')]
final class RefusedWriteSentinel extends Model
{
    public $timestamps = false;
}
