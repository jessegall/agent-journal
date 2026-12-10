<?php

declare(strict_types=1);

namespace App\Skills\Commands\SwitchSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Contracts\SkillCatalogue;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillSwitch;
use App\Skills\Models\DisabledSkill;
use App\Skills\SwitchableSkillValidator;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class SwitchSkillHandler implements CommandHandler
{
    /**
     * @param  DisabledSkillResolver<Option<DisabledSkill>>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private DisabledSkillResolver $skill,

        // ----------[ Dependencies ]----------

        private SkillCatalogue $skills,

    ) {}

    public function handle(SwitchSkillCommand $command): void
    {
        $key = SkillKey::fromString($command->skill);

        if ($command->switch === SkillSwitch::On) {
            $this->switchOn($key, $command);

            return;
        }

        $this->switchOff($key, $command);
    }

    /**
     * Drops the skill's switched-off mark; a skill that is not switched off stays as it is.
     */
    private function switchOn(SkillKey $key, SwitchSkillCommand $command): void
    {
        $this->skills->find($key);

        $disabled = $this->skill->ofSkill($command->skill)->resolve();

        if ($disabled->isDefined()) {
            $disabled->get()->enable();
        }
    }

    /**
     * Marks a skill the owner may switch as switched off, once.
     */
    private function switchOff(SkillKey $key, SwitchSkillCommand $command): void
    {
        $switchable = SwitchableSkillValidator::switchable($this->skills, $key);

        if ($this->skill->ofSkill($command->skill)->resolve()->isEmpty()) {
            DisabledSkill::create($switchable, $command->actor());
        }
    }
}
