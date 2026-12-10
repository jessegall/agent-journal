<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos\Support;

use Carbon\CarbonImmutable;

/**
 * The window a change feed lists the changes of: from its start, up to but not including its end.
 *
 * @deprecated
 */
final readonly class ChangeWindow
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $until) {}
}
