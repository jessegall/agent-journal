<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Shades\Models;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\Fixtures\ForeignUses\Domain\Lamps\Models\Lamp;
use Spatie\LaravelData\Resource;

final class Shade extends RootModel
{
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }

    public function asResource(): Resource
    {
        return ShadeResource::from($this);
    }
}
