<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * What a child agent starts on: its driver's provider, its model and effort, its role, and whether it changes files.
 */
final class AgentStartOptions extends JournalDto
{
    public function __construct(
        public readonly AccountProvider $provider,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $role,
        public readonly bool $isWriter,
    ) {}
}
