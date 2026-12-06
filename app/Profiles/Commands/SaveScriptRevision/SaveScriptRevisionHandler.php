<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveScriptRevision;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use App\Profiles\Models\ProfileDraft;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('A numbered revision must match the locked working copy.')]
final readonly class SaveScriptRevisionHandler implements CommandHandler
{
    public function __construct(
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
        #[Resolver]
        private ProfileResolver $profileResolver,
    ) {}

    /**
     * @return Generator<int, SaveProfileDraftCommand, int, int>
     */
    public function handle(SaveScriptRevisionCommand $command): Generator
    {
        $this->profileResolver->lockedForScriptWork($command->profile, $command->dispatchedBy())->resolve();
        ProfileDraft::createForKeys([$command->profile->key]);
        $draft = $this->profileDraftResolver->lockedFor($command->profile)->resolve();
        $draft->assertWorkingVersion($command->workingVersion);

        return yield new SaveProfileDraftCommand(
            $command->profile,
            $command->savedRevision,
            $draft->workingSource(),
            $command->workingVersion,
        );
    }
}
