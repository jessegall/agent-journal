<?php

declare(strict_types=1);

namespace App\Skills\Commands\RecordSkillRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Skills\Enums\ReadEvidence;
use App\Skills\Policies\SkillPolicy;
use App\Skills\SkillCommand;
use App\States\Data\FactAddress;

/**
 * Records that a session read one of its delivered skills whole, on proven evidence; answers whether it was recorded.
 *
 * @extends SkillCommand<bool>
 */
#[HandledBy(RecordSkillReadHandler::class)]
#[Authorize(SkillPolicy::class, AccessType::Read)]
final readonly class RecordSkillReadCommand extends SkillCommand
{
    public function __construct(
        public string $sessionId,
        public ReadEvidence $evidence,
        public FactAddress|null $address,
        public string $skillKey,
    ) {}
}
