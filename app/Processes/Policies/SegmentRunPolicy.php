<?php

declare(strict_types=1);

namespace App\Processes\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use App\Processes\Models\SegmentRun;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Who may replay a segment's output under a repaired reader: whoever may change the segment's run.
 */
final readonly class SegmentRunPolicy implements Policy
{
    public function __construct(private Gate $gate) {}

    public static function model(): string
    {
        return SegmentRun::class;
    }

    public function test(Actor $caller, SegmentRun $segment): Response
    {
        return $this->gate->forUser($caller)->inspect('edit', $segment->run);
    }
}
