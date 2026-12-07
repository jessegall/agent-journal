<?php

declare(strict_types=1);

namespace App\Processes\Repositories\Support;

use App\Processes\Contracts\StopEvidence as StopEvidenceContract;
use App\Processes\Dtos\StopCheckResult;
use App\Processes\Support\Exceptions\StopCheckMissing;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Dtos\StopCheckReference;

/**
 * Reads a stop attempt of the current session and its results from the records the host's command stored.
 */
final readonly class StopEvidence implements StopEvidenceContract
{
    public function result(StopCheckReference $attempt): StopCheckResult
    {
        $missing = StopCheckMissing::for($attempt->attemptId);
        $record = StopCheckResolver::withIdAndResults($attempt->attemptId)->refusing($missing)->one()->resolve();

        $statuses = [];
        $summaries = [];

        foreach ($record->results as $stopRecord) {
            $statuses[$stopRecord->condition_key] = $stopRecord->status;
            $summaries[$stopRecord->condition_key] = $stopRecord->summary;
        }

        return new StopCheckResult($record->status, $statuses, $summaries);
    }
}
