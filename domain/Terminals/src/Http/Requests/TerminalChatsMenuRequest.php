<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * A terminal asking for the earlier conversations of its folder, in the time zone of its machine.
 */
#[Scoped]
final class TerminalChatsMenuRequest extends TerminalRequest
{
    use ParsesOptionalInput;

    /**
     * The driver whose conversations are requested; all of them when none is named.
     *
     * @return Option<string>
     */
    public function driver(): Option
    {
        return $this->optionalString('driver');
    }

    /**
     * The machine's time zone by its name or its difference with UTC, such as Europe/Amsterdam or +0200; the journal's
     * own when the terminal names none that exists.
     */
    public function timeZone(): string
    {
        $named = (string) $this->header('Journal-Time-Zone');

        $isKnown = Str::isMatch('/^[+-](0\d|1[0-4])[0-5]\d$/', $named) || in_array(
            $named,
            timezone_identifiers_list(),
            true,
        );

        if ($isKnown) {
            return $named;
        }

        return date_default_timezone_get();
    }
}
