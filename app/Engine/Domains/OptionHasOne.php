<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\MatchesOptionKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A link to one record that names this one, whose id column there may be an Option.
 *
 * @template TRelated of Model
 * @template TDeclaring of Model
 *
 * @extends HasOne<TRelated, TDeclaring>
 */
final class OptionHasOne extends HasOne
{
    use MatchesOptionKeys;
}
