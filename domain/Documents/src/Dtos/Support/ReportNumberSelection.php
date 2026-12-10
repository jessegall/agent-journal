<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos\Support;

/**
 * The reports a caller asks about, by their numbers.
 *
 * @deprecated
 */
final readonly class ReportNumberSelection
{
    /**
     * @param  list<int>  $numbers
     */
    public function __construct(public array $numbers) {}
}
