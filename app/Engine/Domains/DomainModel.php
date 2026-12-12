<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Bus\Concerns\RaisesEvents;
use App\Engine\Bus\Contracts\EventRaiser;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Resource;

/**
 * The base of every model of a domain on the engine: keyed by a ULID, writing only its own rows, raising its own events.
 */
abstract class DomainModel extends Model implements EventRaiser
{
    use HasUlids;
    use RaisesEvents;

    /**
     * Every column is written by the model's own methods, so none is open to mass assignment.
     *
     * @var list<string>
     */
    protected $guarded = ['*'];

    // ----------[ Getters ]----------

    /**
     * The model as the one value it is sent out as.
     */
    abstract public function asResource(): Resource;

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public function newEloquentBuilder($query): ModelQuery
    {
        /**
         * @var ModelQuery<static> $builder
         */
        $builder = new ModelQuery($query);

        return $builder;
    }
}
