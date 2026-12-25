<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Reads how much room the copies of projects agents work in take, as each was measured last. Nearly all is what git
 * ignores, such as installed libraries.
 */
final readonly class CopySizeGauge implements HealthGauge
{
    /**
     * How many bytes the copies may take together.
     */
    private const int LIMIT = 40 * 1024 ** 3;

    /**
     * How many copies a reading names.
     */
    private const int NAMED_LIMIT = 3;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $bytes = (float) Agent::query()->withCopy()->sum('copy_bytes');

        $causes = Agent::query()
            ->withCopy()
            ->largestCopyFirst()
            ->limit(self::NAMED_LIMIT)
            ->get()
            ->toBase()
            ->map(self::causeOf(...))
            ->values()
            ->all();

        return new Some(new HealthReading(HealthMeasure::Copies, $bytes, self::LIMIT, $causes));
    }

    /**
     * The agent with the room of its copy, and the page to clear them on.
     */
    private static function causeOf(Agent $agent): HealthCauseData
    {
        $size = HealthUnit::Bytes->write($agent->copy_bytes->getOrElse(0));

        return HealthCauseData::of($agent->familyLabel(), $size, [], new Some(route('agents.copies')));
    }
}
