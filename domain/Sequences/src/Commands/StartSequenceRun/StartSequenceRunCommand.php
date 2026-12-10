<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequenceRun;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use Domain\Sequences\SequenceCommand;

/**
 * @extends SequenceCommand<string>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class StartSequenceRunCommand extends SequenceCommand
{
    public function __construct(public string $sequenceId, public string $sessionId) {}
}
