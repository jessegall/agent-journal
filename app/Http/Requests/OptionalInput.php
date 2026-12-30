<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * Reads input a request may leave out or send empty as an Option.
 */
final readonly class OptionalInput
{
    /**
     * The text the request sends under the key; none when it is missing or empty, or when a list stands there.
     *
     * @param  Request  $request
     * @param  string  $key
     * @return Option<string>
     */
    public static function stringOf(Request $request, string $key): Option
    {
        return Option::fromValue($request->input($key))->filter(is_scalar(...))->flatMap(self::textOf(...));
    }

    /**
     * The text the address names behind the key, never one sent in a body; none for an empty one.
     *
     * @param  Request  $request
     * @param  string  $key
     * @return Option<string>
     */
    public static function addressStringOf(Request $request, string $key): Option
    {
        return Option::fromValue($request->query($key))->filter(is_scalar(...))->flatMap(self::textOf(...));
    }

    /**
     * The value as text; none for an empty one.
     *
     * @param  string|int|float|bool  $value
     * @return Option<string>
     */
    private static function textOf(string|int|float|bool $value): Option
    {
        return Option::fromValue((string) $value);
    }
}
