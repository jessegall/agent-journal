<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * The record a caller asks about the links of.
 *
 * @deprecated
 */
final readonly class RecordSelection
{
    public function __construct(public Model $record) {}
}
