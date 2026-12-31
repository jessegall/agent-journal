<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;

/**
 * A process that keeps the container of its agent from being replaced.
 */
final class HoldingProcessData extends JournalData
{
    /**
     * @param  string  $processId
     * @param  string  $name
     * @param  string  $reference  what a tool names it by: its number, or its id without one
     */
    public function __construct(
        public readonly string $processId,
        public readonly string $name,
        public readonly string $reference,
    ) {}
}
