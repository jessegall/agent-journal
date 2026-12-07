<?php

declare(strict_types=1);

namespace App\Processes\Commands\AssessSegmentOutput;

use App\Processes\Data\SegmentText;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * Interprets an ended segment's output with the approved reader of its operation, validates it and publishes its result
 * receipt or says why there is none. The answer is the receipt id, or empty when there is no result.
 *
 * @extends ProcessCommand<SegmentText>
 */
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class AssessSegmentOutputCommand extends ProcessCommand
{
    public function __construct(public string $segmentRunId) {}
}
