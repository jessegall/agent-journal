<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;

/**
 * Why the program of a machine did not take a newer one.
 */
final class ProgramRefusedData extends JournalData
{
    /**
     * @param  string  $reason
     */
    public function __construct(public readonly string $reason) {}
}
