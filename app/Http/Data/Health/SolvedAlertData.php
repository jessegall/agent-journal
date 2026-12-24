<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Health\Models\HealthAlert;
use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An alert on the journal's health that is over: what was wrong, and from when until when.
 */
#[TypeScript]
final class SolvedAlertData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  CarbonImmutable  $startedAt
     * @param  CarbonImmutable  $endedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable $endedAt,
    ) {}

    /**
     * The alert that ended.
     */
    public static function fromHealthAlert(HealthAlert $alert): self
    {
        $endedAt = CarbonImmutable::parse($alert->ended_at->get());

        return new self($alert->id, $alert->measure->alertTitle(), $alert->started_at->toImmutable(), $endedAt);
    }
}
