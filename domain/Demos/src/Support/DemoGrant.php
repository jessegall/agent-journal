<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Data\JournalDto;
use SensitiveParameter;

/**
 * Who may reach which run of a demo at its address, as long as the session it came from stands.
 */
final class DemoGrant extends JournalDto
{
    public function __construct(
        public readonly string $demoId,
        public readonly int $runNumber,
        public readonly string $actorId,
        #[SensitiveParameter]
        public readonly string $sessionId,
    ) {}
}
