<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandParameterOrder;

use App\Bus\Command;
use DateTimeImmutable;

/**
 * @extends Command<string>
 */
final readonly class StartRunCommand extends Command
{
    public function __construct(
        public string $agentId,
        public DateTimeImmutable $start,
        public string $accountId,
        public string $name,
        public bool $shouldNotify = false,
    ) {}
}
