<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ResetSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Exceptions\ShippedRefused;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillReader;

#[Handles(ResetSkillCommand::class)]
final readonly class ResetSkillHandler extends CommandHandler
{
    public function __construct(private ShippedSkillReader $reader) {}

    /**
     * Resets the parts to what this version ships.
     */
    public function handle(Skill $skill, Actor $actor, ShippedPartsData $data): Skill
    {
        $shipped = $this->reader->of($skill)->getOrThrow(ShippedRefused::notShipped($skill->name));

        $skill->resetShipped($actor, $shipped, $data);

        return $skill;
    }
}
