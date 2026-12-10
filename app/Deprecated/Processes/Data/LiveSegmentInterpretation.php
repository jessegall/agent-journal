<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Data;

/** The provisional reading of a running segment’s committed output. 
 * @deprecated
 */
final class LiveSegmentInterpretation extends Data
{
    public function __construct(public readonly string $text) {}
}
