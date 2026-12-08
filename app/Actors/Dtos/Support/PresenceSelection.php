<?php

declare(strict_types=1);

namespace App\Actors\Dtos\Support;

use App\Actors\PresenceWindow;
use Carbon\CarbonImmutable;

/**
 * Who a caller asks to count as present: seen within the window before the moment, among these ids when any are named.
 */
final readonly class PresenceSelection
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(
        public CarbonImmutable $observedAt,
        public PresenceWindow $window,
        public array $ids = [],
    ) {}
}
