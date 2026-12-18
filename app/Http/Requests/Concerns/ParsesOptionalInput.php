<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Engine\Options\Option;
use App\Http\Requests\OptionalInput;

/**
 * Reads input a request may leave out or send empty as an Option.
 */
trait ParsesOptionalInput
{
    /**
     * The text sent under the key; none when it is missing or empty.
     *
     * @param  string  $key
     * @return Option<string>
     */
    protected function optionalString(string $key): Option
    {
        return OptionalInput::stringOf($this, $key);
    }
}
