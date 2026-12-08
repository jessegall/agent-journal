<?php

declare(strict_types=1);

namespace App\Skills\Commands\RefreshRequestedSkills;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillRefreshRequestResolver;
use App\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

/**
 * Runs the refresh when a refresh request waits.
 */
#[Atomic]
final readonly class RefreshRequestedSkillsHandler implements CommandHandler
{
    /**
     * @param  SkillRefreshRequestResolver<Option<SkillRefreshRequest>>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(SkillRefreshRequestResolver::PENDING)]
        private SkillRefreshRequestResolver $request,

    ) {}

    /**
     * @return Generator<int, RefreshSkillsCommand, mixed, void>
     */
    public function handle(RefreshRequestedSkillsCommand $command): Generator
    {
        if (! $this->request->exists()) {
            return;
        }

        yield new RefreshSkillsCommand();
    }
}
