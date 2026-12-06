<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Fixtures;

use Carbon\CarbonImmutable;
use Domain\Reporting\Models\ReporterRun;
use Tests\Support\Seeding\TestJournal;

/**
 * The reporter runs of named agents, made as the reporter makes them and read back by the agent's name.
 */
final readonly class ReporterFixtureBuilder
{
    public function __construct(private TestJournal $journal) {}

    /**
     * A running run of the named agent over the window.
     */
    public function run(string $agent, CarbonImmutable $from, CarbonImmutable $until): self
    {
        ReporterRun::create($this->journal->actorCalled($agent), $from, $until);

        return $this;
    }

    /**
     * The named agent's running run filed the report, as its agent's filing ends it.
     */
    public function filed(string $agent, string $reportId): self
    {
        $this->runOf($agent)->fileReport($reportId);

        return $this;
    }

    /**
     * The newest run of the named agent, read as saved.
     */
    public function runOf(string $agent): ReporterRun
    {
        $reporter = $this->journal->actorCalled($agent);

        return ReporterRun::query()
            ->where('actor_type', $reporter->actorType())
            ->where('actor_id', $reporter->actorId())
            ->orderByDesc('created_at')
            ->firstOrFail();
    }
}
