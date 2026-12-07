<?php

declare(strict_types=1);

namespace App\Processes\Commands\AssessSegmentOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ResultReceipt;
use App\Processes\Models\SegmentRun;
use App\Processes\SegmentAssessor;
use PhpOption\None;
use PhpOption\Option;

/**
 * Assesses an ended segment with its operation's approved pair; a segment with no approved proven reader awaits its reader.
 */
final readonly class AssessSegmentOutputHandler implements CommandHandler
{
    public function __construct(private SegmentAssessor $assessments) {}

    /** @return Option<ResultReceipt> */
    public function handle(AssessSegmentOutputCommand $command): Option
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);
        $pairs = $this->assessments->pairOf($segment);

        if ($pairs === []) {
            return None::create();
        }

        return $this->assessments->assess($segment, $pairs[0]);
    }
}
