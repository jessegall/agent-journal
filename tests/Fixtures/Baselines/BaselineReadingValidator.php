<?php

declare(strict_types=1);

namespace Tests\Fixtures\Baselines;

/**
 * A fixture check that lets known faults through by reading them from a baseline file, which NoBaselineTest names.
 */
final readonly class BaselineReadingValidator
{
    private const string KNOWN_FAULTS = 'tests/Architecture/Support/fixture-baseline.json';

    public function knownFaults(): string
    {
        return self::KNOWN_FAULTS;
    }

    public function label(): string
    {
        return 'faults';
    }
}
