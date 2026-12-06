<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveScriptRevision;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use App\Profiles\Models\Profile;
use App\Profiles\ProfileDraftService;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Locked;
use Generator;

#[AtomicChildren('A numbered revision must match the locked working copy.')]
final readonly class SaveScriptRevisionHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftService $profileDrafts,

    ) {}

    /**
     * @return Generator<int, SaveProfileDraftCommand, int, int>
     */
    public function handle(SaveScriptRevisionCommand $command): Generator
    {
        $this->profile->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();
        $draft = $this->profileDrafts->lockedDraftOf($command->profile);
        $draft->assertWorkingVersion($command->workingVersion);

        return (yield from Child::run(new SaveProfileDraftCommand(
            $command->profile,
            $command->savedRevision,
            $draft->workingSource(),
            $command->workingVersion,
        )))->get();
    }
}
