<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One question of a reply, with the answers it offers.
 */
final class AskedQuestion extends JournalDto
{
    /**
     * @param  list<OfferedAnswer>  $choices
     */
    public function __construct(
        #[Max(40)]
        public readonly string $text,
        public readonly bool $takesSeveral,
        #[Min(2), Max(5)]
        public readonly array $choices,
    ) {}
}
