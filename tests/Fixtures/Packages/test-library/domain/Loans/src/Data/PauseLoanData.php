<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;

/**
 * Why the work on a loan is paused; without a reason it goes on.
 */
final class PauseLoanData extends CommandData
{
    /**
     * @param  Option<string>  $reason
     */
    public function __construct(
        public readonly Option $reason,
    ) {}

    /**
     * The values checked by their rules.
     *
     * @param  string|Option<string>|null  $reason
     * @return static
     */
    public static function new(string|Option|null $reason = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
