<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use Illuminate\Console\Command;

/**
 * Reads an option a command may be given without a value, such as --request-key or --after; none when it is left out.
 *
 * @mixin Command
 */
trait ReadsOptionalOption
{
    private function optionalOption(string $name): string|null
    {
        $value = $this->option($name);

        if (! is_string($value)) {
            return null;
        }

        return $value;
    }
}
