<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignUses\Domain\Lamps\Models;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\Resource;

final class Lamp extends RootModel
{
    public function bulbs(): HasMany
    {
        return $this->hasMany(Bulb::class);
    }

    public function asResource(): Resource
    {
        return LampResource::from($this);
    }
}
