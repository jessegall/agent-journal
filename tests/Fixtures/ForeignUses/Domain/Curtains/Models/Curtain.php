<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Curtains\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Models\Lamp;

final class Curtain extends Model
{
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }
}
