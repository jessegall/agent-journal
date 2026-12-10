<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * The two records a caller asks about the links of.
 *
 * @deprecated
 */
final readonly class RecordPairSelection
{
    public function __construct(
        public Model $first,
        public Model $second,
    ) {}
}
