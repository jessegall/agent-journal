<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;

/**
 * Reads whether what is shared cannot be opened at the public address.
 */
final readonly class PublicAddressGauge implements HealthGauge
{
    /**
     * No part may fail.
     */
    private const int LIMIT = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $causes = [];

        foreach (JournalTunnel::query()->turnedOn()->option() as $tunnel) {
            foreach ($tunnel->failedReach() as $reach) {
                $causes[] = HealthCauseData::of($reach->label(), __('journal-links.reach.again'));
            }
        }

        return new Some(new HealthReading(HealthMeasure::PublicAddress, count($causes), self::LIMIT, $causes));
    }
}
