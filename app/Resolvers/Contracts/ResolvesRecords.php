<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * A subject that offers every way of reading its records: one, optional, many and page, each by id and in a scope.
 * The ResolvesRecords trait gives all of them.
 *
 * @template M of Model
 *
 * @extends ResolvesOneById<M>
 * @extends ResolvesOptionalById<M>
 * @extends ResolvesManyById<M>
 * @extends ResolvesPageById<M>
 * @extends ResolvesOneInScope<M>
 * @extends ResolvesOptionalInScope<M>
 * @extends ResolvesManyInScope<M>
 * @extends ResolvesPageInScope<M>
 */
interface ResolvesRecords extends
    ResolvesManyById,
    ResolvesManyInScope,
    ResolvesOneById,
    ResolvesOneInScope,
    ResolvesOptionalById,
    ResolvesOptionalInScope,
    ResolvesPageById,
    ResolvesPageInScope {}
