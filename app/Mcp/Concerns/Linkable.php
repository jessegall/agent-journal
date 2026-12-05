<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use App\Records\LinkAccess;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Model;

/**
 * Lets a model link to any other model. The other model is always one the caller already read through its own
 * scoped query, and linked models are only found among a query the caller is allowed to read.
 *
 * @mixin Model
 */
trait Linkable
{
    /**
     * The model's link type: its alias in the morph map, worked out from its place (MorphAliases).
     */
    public static function linkType(): string
    {
        $model = static::query()->getModel();

        return $model->getMorphClass();
    }

    /**
     * A record of this model named by its id, without reading it.
     */
    public static function identityOf(string $id): RecordIdentity
    {
        return new RecordIdentity(static::linkType(), $id);
    }

    public function isLinkedTo(Model $other): bool
    {
        return Link::query()->between($this, $other)->exists();
    }

    public function links(): LinkAccess
    {
        return new LinkAccess($this);
    }
}
