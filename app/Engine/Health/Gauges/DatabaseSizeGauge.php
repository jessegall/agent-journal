<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\ConnectionInterface;
use Override;

/**
 * Reads how much the database of the journal takes on disk.
 */
final readonly class DatabaseSizeGauge implements HealthGauge
{
    /**
     * How many bytes it may take.
     */
    private const int LIMIT = 5 * 1024 ** 3;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $bytes = (float) $this->database->scalar('select pg_database_size(current_database())');

        return new Some(new HealthReading(HealthMeasure::Database, $bytes, self::LIMIT));
    }
}
