<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Enums\WaiterHeader;
use Illuminate\Http\Request;

/**
 * The secret a user's machine made for itself, which its programs send so a session starts again only where it is kept.
 * The journal keeps and compares its digest alone.
 */
final class MachineMark
{
    /**
     * The start named by the machine, when it has a valid identity.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public static function startIn(Request $request): Option
    {
        return WaiterHeader::MachineStart->in($request)
            ->filter(static fn (string $start): bool => preg_match('/\A[a-zA-Z0-9-]{1,100}\z/', $start) === 1);
    }

    /**
     * The digest of the mark the request carries; none without a well-formed one.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public static function in(Request $request): Option
    {
        return Option::fromValue($request->header(WaiterHeader::MachineMark->value))
            ->filter(static fn (string $mark): bool => preg_match('/\A[a-f0-9]{32}\z/', $mark) === 1)
            ->map(TerminalSecret::digestOf(...));
    }

    /**
     * What the machine of the request calls itself; none without a plain name.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public static function nameIn(Request $request): Option
    {
        return Option::fromValue($request->header(WaiterHeader::MachineName->value))
            ->filter(static fn (string $name): bool => preg_match('/\A[A-Za-z0-9._ -]{1,100}\z/', $name) === 1);
    }
}
