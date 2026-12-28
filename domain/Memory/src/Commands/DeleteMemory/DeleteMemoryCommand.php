<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\DeleteMemory;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Memory\Commands\MemoryCommand;
use Domain\Memory\Models\Memory;

/**
 * Deletes a memory.
 *
 * @extends MemoryCommand<void>
 */
#[DeletesWork(Memory::class)]
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Memory::class, Authorize::Delete)]
final readonly class DeleteMemoryCommand extends MemoryCommand
{
    public function __construct(
        #[Target(Memory::class)]
        public string $memoryId,
    ) {}
}
