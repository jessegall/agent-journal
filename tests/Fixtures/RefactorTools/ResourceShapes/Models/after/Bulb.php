<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Models;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\Fixtures\RefactorTools\ResourceShapes\Resources\BulbResource;

/**
 * @property string $id
 * @property string $lamp_id
 * @property int $watts
 * @property-read Lamp|null $lamp
 */
final class Bulb extends ChildModel
{
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }

    public function root(): BelongsTo
    {
        return $this->lamp();
    }

    public function asResource(): BulbResource
    {
        return BulbResource::from($this);
    }
}
