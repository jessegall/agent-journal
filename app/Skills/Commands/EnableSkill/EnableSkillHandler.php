<?php

declare(strict_types=1);

namespace App\Skills\Commands\EnableSkill;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\DisabledSkill;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(DisabledSkill::class, new PredicateScope('ofSkill', new Bind('skill')))]

final readonly class EnableSkillHandler implements CommandHandler
{
    /**
     * @param  DisabledSkillResolver<Option<DisabledSkill>>  $disabled
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private DisabledSkillResolver $disabled,

        // ----------[ Dependencies ]----------

        private SkillRepository $skills,

    ) {}

    public function handle(EnableSkillCommand $command): void
    {
        $this->skills->find(SkillKey::fromString($command->skill));

        $disabled = $this->disabled->resolve();

        if ($disabled->isEmpty()) {
            return;
        }

        $disabled->get()->enable();
    }
}
