<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RecordSkillRead;

use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\SkillCommand;
use App\Deprecated\States\Data\FactAddress;

/**
 * Records that a session read one of its delivered skills whole, on proven evidence; answers whether it was recorded.
 *
 * @extends SkillCommand<bool>
 *
 * @deprecated
 */
final readonly class RecordSkillReadCommand extends SkillCommand
{
    public function __construct(
        public string $sessionId,
        public ReadEvidence $evidence,
        public FactAddress|null $address,
        public string $skillKey,
    ) {}
}
