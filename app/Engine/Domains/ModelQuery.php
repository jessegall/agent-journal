<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The query of a domain model: Eloquent's builder with reads that give back an Option.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
final class ModelQuery extends Builder
{
    /**
     * The first record the query finds; none when it finds none.
     *
     * @return Option<TModel>
     */
    public function option(): Option
    {
        $first = $this->first();

        return Option::fromValue($first);
    }
}
