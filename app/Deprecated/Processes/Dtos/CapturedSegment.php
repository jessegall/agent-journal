<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Resources\OutputChunkResource;
use App\Deprecated\Processes\Resources\ProcessRunResource;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use Spatie\LaravelData\Dto;

/**
 * A segment as the evidence checks read it: its run, itself and the chunks of output it stored, in order.
 *
 * @deprecated
 */
final class CapturedSegment extends Dto
{
    /**
     * @param  iterable<OutputChunkResource>  $chunks
     */
    public function __construct(
        public readonly ProcessRunResource $run,
        public readonly SegmentRunResource $segment,
        public readonly iterable $chunks,
    ) {}
}
