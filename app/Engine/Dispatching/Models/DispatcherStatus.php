<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Models;

use App\Engine\Dispatching\Resources\DispatcherStatusResource;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * What one dispatcher of an installation has to signal, and how its signals were taken.
 *
 * @property string $id
 * @property string $installation
 * @property string $key
 * @property bool $enabled
 * @property int $revision
 * @property int $places
 * @property int $person_revision
 * @property int $other_revision
 * @property int $settled_person_revision
 * @property int $settled_other_revision
 * @property string|null $due_at
 * @property int $last_offer
 * @property ClearableOption<int> $outstanding
 * @property int|null $offer_generation
 * @property string|null $expires_at
 * @property int|null $served_round
 * @property int $given
 * @property int $taken
 * @property int $failures
 * @property ClearableOption<string> $retry_at
 * @property ClearableOption<string> $last_failure
 * @property string|null $last_signal_at
 * @property string|null $last_taken_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('dispatcher_statuses')]
final class DispatcherStatus extends RootModel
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
            'enabled' => 'boolean',
            'revision' => 'integer',
            'places' => 'integer',
            'last_offer' => 'integer',
            'given' => 'integer',
            'taken' => 'integer',
            'failures' => 'integer',
            'outstanding' => ClearableOption::class,
            'retry_at' => ClearableOption::class,
            'last_failure' => ClearableOption::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DispatcherStatusResource
    {
        return DispatcherStatusResource::from($this);
    }
}
