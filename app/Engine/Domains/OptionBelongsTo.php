<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * A link to one record whose id column may be an Option: it reads the id in the Option, and links to nothing when the
 * Option is empty.
 *
 * @template TRelated of Model
 * @template TDeclaring of Model
 *
 * @extends BelongsTo<TRelated, TDeclaring>
 */
final class OptionBelongsTo extends BelongsTo
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function getForeignKeyFrom(Model $model)
    {
        $key = parent::getForeignKeyFrom($model);

        return Option::ensure($key)->getOrElse(null);
    }
}
