<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use PhpOption\Option;

/**
 * Reads input a request may leave out or send empty as an Option.
 */
trait ParsesOptionalInput
{
    /**
     * The text sent under the key; none when it is missing or empty.
     *
     * @return Option<string>
     */
    protected function optionalString(string $key): Option
    {
        $text = $this->string($key)->toString();

        return Option::fromValue($text, '');
    }
}
