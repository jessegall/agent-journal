<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Models;

use App\Engine\Dispatching\Enums\EngineMode;
use App\Engine\Dispatching\Resources\EngineOwnerResource;
use App\Engine\Domains\RootModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * The engine of an installation that may publish signals now; its generation rises with every new one.
 *
 * @property string $id
 * @property string $installation
 * @property string $instance
 * @property int $generation
 * @property int $round
 * @property EngineMode $mode
 * @property CarbonImmutable $progressed_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('engine_owners')]
final class EngineOwner extends RootModel
{
    /**
     * {@inheritDoc}
     */
    public $timestamps = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'round' => 'integer',
            'mode' => EngineMode::class,
            'progressed_at' => 'immutable_datetime',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): EngineOwnerResource
    {
        return EngineOwnerResource::from($this);
    }
}
