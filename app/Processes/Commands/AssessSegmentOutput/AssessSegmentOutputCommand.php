<?php

declare(strict_types=1);

namespace App\Processes\Commands\AssessSegmentOutput;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;
use App\Support\Data\RecordIdentity;

/**
 * Interprets an ended segment's output with the approved reader of its operation, validates it and publishes its result
 * receipt or says why there is none. The answer is the published receipt when there is one.
 *
 * @extends ProcessCommand<RecordIdentity>
 */
#[Authorize(ProcessPolicy::class, AccessType::Update)]
final readonly class AssessSegmentOutputCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
