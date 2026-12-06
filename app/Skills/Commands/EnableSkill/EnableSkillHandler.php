<?php

declare(strict_types=1);

namespace App\Skills\Commands\EnableSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;

final readonly class EnableSkillHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private DisabledSkillResolver $skill,

        // ----------[ Dependencies ]----------

        private SkillRepository $skills,

    ) {}

    public function handle(EnableSkillCommand $command): void
    {
        $key = SkillKey::fromString($command->skill);
        $this->skills->find($key);

        $disabled = $this->skill->withScope(fn (JournalBuilder $query) => $query->ofSkill($key->key))
            ->optional()
            ->resolve();

        if ($disabled->isEmpty()) {
            return;
        }

        $disabled->get()->enable();
    }
}
