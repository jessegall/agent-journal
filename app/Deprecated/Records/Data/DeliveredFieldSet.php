<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Data;

use Spatie\LaravelData\Data;

/**
 * The fields a producer's codec wrote for one recorded change, kept with its delivery until the change is taken.
 *
 * @deprecated
 */
final class DeliveredFieldSet extends Data
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(public readonly array $values) {}
}
