<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Concerns;

use Illuminate\Console\Command;

/**
 * Reads an option a command may be given without a value, such as --request-key or --after; none when it is left out.
 *
 * @mixin Command
 *
 * @deprecated
 */
trait ParsesOptionalOption
{
    private function optionalOption(string $name): string|null
    {
        $value = $this->option($name);

        if (! $this->isValueText($value)) {
            return null;
        }

        return $value;
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    private function isValueText(mixed $value): bool
    {
        return is_string($value);
    }
}
