<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Tests\Fixtures\RefactorTools\ResourceShapes\Resources\LampResource;

/**
 * @property string $id
 * @property string $name
 * @property-read ClearableOption<string> $label
 * @property-write string|Option<string> $label
 * @property string $secret
 * @property Carbon|null $created_at
 * @property-read Collection<int, Bulb> $bulbs
 * @property-read int|null $bulbs_count
 */
final class Lamp extends RootModel
{
    protected $hidden = [
        'secret',
    ];

    public function bulbs(): HasMany
    {
        return $this->hasMany(Bulb::class);
    }

    public function asResource(): LampResource
    {
        return LampResource::from($this);
    }
}
