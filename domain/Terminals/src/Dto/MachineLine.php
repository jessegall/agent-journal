<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Carbon;
use SensitiveParameter;

/**
 * The line an owner can use once to connect a machine.
 */
final class MachineLine extends JournalDto
{
    public function __construct(
        #[SensitiveParameter]
        public readonly string $code,
        public readonly Carbon $expiresAt,
    ) {}
}
