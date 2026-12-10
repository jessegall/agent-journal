<?php

declare(strict_types=1);

namespace App\States\Concerns;

use App\Bus\Contracts\ResultOrigin;

/**
 * A reply origin named by the state method that answered, as Class::method.
 *
 * @phpstan-require-implements ResultOrigin
 *
 * @deprecated
 */
trait NamesReplyMethod
{
    public function method(): string
    {
        $class = $this->receiver::class;

        return "{$class}::{$this->method}";
    }
}
