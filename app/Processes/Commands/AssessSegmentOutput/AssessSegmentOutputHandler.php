<?php

declare(strict_types=1);

namespace App\Processes\Commands\AssessSegmentOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\SegmentRun;
use App\Processes\SegmentAssessments;

/**
 * Assesses an ended segment with its operation's approved pair; a segment with no approved proven reader awaits its reader.
 */
final readonly class AssessSegmentOutputHandler implements CommandHandler
{
    public function __construct(private SegmentAssessments $assessments) {}

    public function handle(AssessSegmentOutputCommand $command): string
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);
        $pairs = $this->assessments->pairOf($segment);

        if ($pairs === []) {
            return '';
        }

        return $this->assessments->assess($segment, $pairs[0]);
    }
}
