<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos\Support;

use Carbon\CarbonImmutable;

/** The cut-off time and batch size of the due editor scan. 
 * @deprecated
 */
final readonly class EditorDeadline
{
    public function __construct(public CarbonImmutable $now, public int $limit) {}
}
