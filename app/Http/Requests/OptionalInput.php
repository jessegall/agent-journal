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
     * The text the request sends under the key; none when it is missing or empty.
     *
     * @param  Request  $request
     * @param  string  $key
     * @return Option<string>
     */
    public static function stringOf(Request $request, string $key): Option
    {
        $text = $request->string($key)->toString();

        return Option::fromValue($text, '');
    }
}
