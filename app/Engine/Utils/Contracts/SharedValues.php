<?php

declare(strict_types=1);

namespace App\Engine\Utils\Contracts;

use App\Engine\Utils;
use Closure;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Values that several programs change at once, without one waiting for another. A change is kept only when the value is
 * still the one it was made of; else it is made again of what stands there then.
 */
#[Scoped]
#[Bind(Utils\RedisSharedValues::class)]
interface SharedValues
{
    /**
     * The value as it stands now; empty when nothing was kept under the key.
     *
     * @param  string  $key
     * @return array<array-key, mixed>
     */
    public function read(string $key): array;

    /**
     * Makes the value anew of what stands there and gives it back. The change may run more than once, so it does
     * nothing but that. One that changes nothing writes nothing.
     *
     * @param  string  $key
     * @param  int  $seconds  how long the value is kept
     * @param  Closure(array<array-key, mixed>): array<array-key, mixed>  $change
     * @return array<array-key, mixed>
     */
    public function change(string $key, int $seconds, Closure $change): array;
}
