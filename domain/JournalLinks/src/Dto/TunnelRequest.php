<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\SignIns\Dto\SignInDetails;

/**
 * The tunnel a program is to open: its name at the service, the door it leads to, and whose it is.
 */
final class TunnelRequest extends JournalDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $door,
        public readonly SignInDetails $signIn,
    ) {}
}
