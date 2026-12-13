<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;
use DateTimeImmutable;

/**
 * What a script reads when the weather changes.
 */
final class WeatherValues extends JournalDto
{
    public function __construct(
        #[Help('fixtures.weather.sky')]
        public readonly string $sky,
        public readonly int $rain,
        #[Help('fixtures.weather.at')]
        public readonly DateTimeImmutable $at,
    ) {}
}
