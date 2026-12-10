<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelTimestampCastValidator\Bad\Models;

use Illuminate\Database\Eloquent\Model;

final class Moon extends Model
{
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'size' => 'integer',
        ];
    }

    protected $casts = ['updated_at' => 'datetime'];
}
