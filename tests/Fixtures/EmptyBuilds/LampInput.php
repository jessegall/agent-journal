<?php

declare(strict_types=1);

namespace Tests\Fixtures\EmptyBuilds;

use App\Engine\Data\JournalDto;

final class LampInput extends JournalDto
{
    public function __construct(public readonly string $name = 'Lamp') {}
}
