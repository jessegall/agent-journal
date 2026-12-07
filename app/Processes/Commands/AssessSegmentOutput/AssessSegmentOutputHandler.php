<?php

declare(strict_types=1);

namespace App\Processes\Commands\AssessSegmentOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\SegmentText;
use App\Processes\Models\ResultReceipt;
use App\Processes\Models\SegmentRun;
use App\Processes\SegmentAssessor;

/**
 * Assesses an ended segment with its operation's approved pair; a segment with no approved proven reader awaits its reader.
 */
final readonly class AssessSegmentOutputHandler implements CommandHandler
{
    public function __construct(private SegmentAssessor $assessments) {}

    public function handle(AssessSegmentOutputCommand $command): SegmentText
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);
        $pairs = $this->assessments->pairOf($segment);

        if ($pairs === []) {
            return SegmentText::from(['text' => '']);
        }

        $receipt = $this->assessments->assess($segment, $pairs[0]);
        $text = $receipt->map(self::idOf(...))->getOrElse('');

        return SegmentText::from(['text' => $text]);
    }

    private static function idOf(ResultReceipt $receipt): string
    {
        return $receipt->id;
    }
}
