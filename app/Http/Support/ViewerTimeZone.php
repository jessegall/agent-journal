<?php

declare(strict_types=1);

namespace App\Http\Support;

use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;

/**
 * The time zone of who looks, as their browser says, for a time the server writes into words.
 */
final readonly class ViewerTimeZone
{
    /**
     * The cookie the browser names its time zone in.
     */
    public const string COOKIE = 'time_zone';

    public function __construct(
        private Request $request,
        #[Config('app.timezone')]
        private string $serverZone,
    ) {}

    /**
     * The moment in the zone of who looks; in that of the server when the browser named none it knows.
     */
    public function timeOf(CarbonImmutable $moment): CarbonImmutable
    {
        $given = $this->request->cookie(self::COOKIE);
        $isKnown = in_array($given, timezone_identifiers_list(), true);
        $zone = $isKnown ? $given : $this->serverZone;

        return $moment->setTimezone($zone);
    }
}
