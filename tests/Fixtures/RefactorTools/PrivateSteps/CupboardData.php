<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PrivateSteps;

use App\Engine\Data\JournalData;

final class CupboardData extends JournalData
{
    public function __construct(
        public readonly string $title,
    ) {}
}
