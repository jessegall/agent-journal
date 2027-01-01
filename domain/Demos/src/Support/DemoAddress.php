<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * The address a demo answers at: a name of its own under .localhost, on one fixed port.
 */
final readonly class DemoAddress
{
    public const int PORT = 54720;

    private const string END = '.localhost:'.self::PORT;

    /**
     * The origin of the demo with this host name, such as http://shop-k3f9.localhost:54720.
     */
    public static function originOf(string $hostName): string
    {
        return "http://{$hostName}".self::END;
    }

    /**
     * The host name of the demo at the origin; none when the origin is no demo's.
     *
     * @param  string  $origin
     * @return Option<string>
     */
    public static function hostNameOf(string $origin): Option
    {
        $name = Str::between($origin, 'http://', self::END);

        if (self::originOf($name) === $origin && preg_match('/^[a-z0-9-]{1,63}$/', $name) === 1) {
            return new Some($name);
        }

        return new None();
    }
}
