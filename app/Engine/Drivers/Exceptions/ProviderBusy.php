<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Drivers\Enums\ProviderTrouble;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * A try of a turn the journal ended, as the provider of its driver does not answer now.
 */
final class ProviderBusy extends RuntimeException
{
    /**
     * @param  ProviderTrouble  $trouble
     * @param  CarbonImmutable  $since  when the provider first refused the turn, in this try or an earlier one
     * @param  bool  $isPatienceOver  whether that is so long ago that the turn goes on elsewhere
     * @param  bool  $hasWorked  whether the turn wrote something or used a tool before
     */
    public function __construct(
        public readonly ProviderTrouble $trouble,
        public readonly CarbonImmutable $since,
        public readonly bool $isPatienceOver,
        public readonly bool $hasWorked,
    ) {
        parent::__construct("The provider of the turn is busy: {$trouble->value}.");
    }
}
