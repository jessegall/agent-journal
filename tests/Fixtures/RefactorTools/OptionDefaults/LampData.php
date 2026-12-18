<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionDefaults;

use App\Engine\Data\JournalData;

/**
 * The values of a new lamp.
 */
final class LampData extends JournalData
{
    public function __construct(
        public readonly string $name,
    ) {}
}
