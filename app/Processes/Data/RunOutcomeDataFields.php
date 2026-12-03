<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Http\Creation\Exceptions\MissingFields;
use App\Processes\Dtos\RunOutcomeData;
use Spatie\LaravelData\Optional;

final class RunOutcomeDataFields
{
    private string $runId;

    private RunOutcomeSummaryData|Optional $summary;

    public function __construct()
    {
        $this->summary = Optional::create();
    }

    public function runId(string $runId): self
    {
        $this->runId = $runId;

        return $this;
    }

    public function summary(RunOutcomeSummaryData|Optional $summary): self
    {
        $this->summary = $summary;

        return $this;
    }

    public function finish(): RunOutcomeData
    {
        if (! isset($this->runId)) {
            throw MissingFields::forType(RunOutcomeData::class, 'runId');
        }

        return RunOutcomeData::from(['runId' => $this->runId, 'summary' => $this->summary]);
    }
}
