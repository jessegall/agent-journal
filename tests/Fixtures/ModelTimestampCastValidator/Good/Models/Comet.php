<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelTimestampCastValidator\Good\Models;

use Illuminate\Database\Eloquent\Model;

final class Comet extends Model
{
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }
}
