<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads;

use App\Deprecated\Support\Reads\Contracts\ReadLog as ReadLogContract;
use App\Deprecated\Support\Reads\Dtos\ReadCount;
use Psr\Log\LoggerInterface;

/**
 * Writes what one entry read to the debug log: its label and counts, never SQL text or keys. It touches no database.
 *
 * @deprecated
 */
final readonly class ReadLog implements ReadLogContract
{
    public function __construct(private LoggerInterface $logger) {}

    public function record(string $label, ReadCount $counts): void
    {
        $this->logger->debug('reads', [
            'label' => $label,
            'models_loaded' => $counts->modelsLoaded,
            'queries_run' => $counts->queriesRun,
            'queries_refused' => $counts->queriesRefused,
        ]);
    }
}
