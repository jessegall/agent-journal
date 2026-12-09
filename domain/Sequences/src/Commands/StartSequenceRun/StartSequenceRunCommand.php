<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequenceRun;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\SequenceCommand;

/**
 * @extends SequenceCommand<string>
 */
#[NeedsOneSnapshot]
#[HandledBy(StartSequenceRunHandler::class)]
#[Authorize(SequencePolicy::class, AccessType::Read)]
final readonly class StartSequenceRunCommand extends SequenceCommand
{
    public function __construct(public string $sequenceId, public string $sessionId) {}
}
