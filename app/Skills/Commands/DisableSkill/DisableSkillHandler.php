<?php

declare(strict_types=1);

namespace App\Skills\Commands\DisableSkill;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\DisabledSkill;
use App\Skills\SwitchableSkillCheck;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;

final readonly class DisableSkillHandler implements CommandHandler
{
    public function __construct(
        private SkillRepository $skills,
        private CurrentActor $actors,
        #[Resolver]
        private DisabledSkillResolver $disabledSkillResolver,
    ) {}

    public function handle(DisableSkillCommand $command): void
    {
        $key = SwitchableSkillCheck::switchable($this->skills, SkillKey::fromString($command->skill));

        $disabled = $this->disabledSkillResolver->withScope(fn (JournalBuilder $query) => $query->ofSkill($key->key))
            ->optional()
            ->resolve();

        if ($disabled->isEmpty()) {
            DisabledSkill::create($key, $this->actors->actor());
        }
    }
}
