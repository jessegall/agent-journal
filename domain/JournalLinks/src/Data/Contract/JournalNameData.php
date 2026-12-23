<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use Domain\JournalLinks\Support\OutsideName;

/**
 * What a journal calls itself over the line.
 */
final class JournalNameData extends JournalData
{
    public function __construct(
        public readonly string $name = '',
    ) {}

    /**
     * The name as this journal keeps and shows it.
     */
    public function safeName(): string
    {
        return OutsideName::of($this->name);
    }
}
