<?php

declare(strict_types=1);

namespace App\Skills\Commands\EnableSkill;

use App\Bus\Contracts\CommandHandler;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillKey;
use App\Skills\Models\DisabledSkill;

final readonly class EnableSkillHandler implements CommandHandler
{
    public function __construct(private SkillRepository $skills) {}

    public function handle(EnableSkillCommand $command): void
    {
        $key = SkillKey::fromString($command->skill);
        $this->skills->find($key);
        $disabled = DisabledSkill::findOf($key);

        if ($disabled === null) {
            return;
        }

        $disabled->enable();
    }
}
