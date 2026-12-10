<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReassessSegmentOutput;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessRunPolicy;
use App\Processes\ProcessCommand;
use App\Support\Data\RecordIdentity;

/**
 * A user, or the actor who ran it, replays a finished normal segment's retained output with the now active approved
 * reader: a new assessment linked to the old one, and a receipt when it is valid. The answer is the published receipt when there is one.
 *
 * @extends ProcessCommand<RecordIdentity>
 */
#[HandledBy(ReassessSegmentOutputHandler::class)]
#[Authorize(ProcessRunPolicy::class, AccessType::Test, across: ['acrossActors', 'acrossProjects'])]
final readonly class ReassessSegmentOutputCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
