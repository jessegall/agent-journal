<?php

declare(strict_types=1);

namespace App\Skills\Commands\RecordSkillRead;

use App\Skills\Enums\ReadEvidence;
use App\Skills\SkillCommand;
use App\States\Data\FactAddress;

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
