<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumValueStringValidator\Models;

use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\EnumValueStringValidator\Enums\MoonPhase;

final class Moon extends Model
{
    protected function casts(): array
    {
        return [
            'phase' => MoonPhase::class,
            'name' => 'string',
        ];
    }
}
