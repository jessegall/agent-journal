<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\SwitchSkill;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Skills\DisabledSkillResolver;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Enums\SkillSwitch;
use App\Deprecated\Skills\Models\DisabledSkill;
use App\Deprecated\Skills\SwitchableSkillValidator;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Skills\Commands\SwitchSkill\SwitchSkillCommand;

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
