<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Data;

use App\Engine\Data\CommandData;
use App\Engine\Goals\Priority;

/**
 * How pressing the return of a book is.
 */
final class RequestLoanData extends CommandData
{
    public function __construct(
        public readonly int $priority = Priority::Normal->value,
    ) {}

    /**
     * The values checked by their rules.
     */
    public static function new(int $priority = Priority::Normal->value): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
