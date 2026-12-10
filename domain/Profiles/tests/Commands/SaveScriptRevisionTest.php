<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Exceptions\InvalidScript;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(SaveScriptRevisionCommand::class)]
final class SaveScriptRevisionTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['profile_drafts', 'profile_draft_edits', 'profile_draft_revisions'];

    public function test_invalid_text_stays_unpublished_and_the_checked_version_gets_one_revision(): void
    {
        $key = StartProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles();
        $this->journal->run(new EditScriptDraftCommand($key, new DraftReplacement(0, 0, '', 'UNKNOWN')));
        $this->journal->assertRefused(
            InvalidScript::class,
            fn () => $this->journal->run(new SaveScriptRevisionCommand($key, 1, 0)),
        );

        $valid = '# Valid';
        $this->journal->run(new EditScriptDraftCommand($key, new DraftReplacement(1, 0, 'UNKNOWN', $valid)));
        $this->assertSame(1, $this->journal->run(new SaveScriptRevisionCommand($key, 2, 0))->get());
        $this->journal->assertRefused(
            ProfileDraftRefused::class,
            fn () => $this->journal->run(new SaveScriptRevisionCommand($key, 1, 1)),
        );
        $this->assertSame($valid, WorkingDraftResolver::of($key)->resolve()->sourceAt(1)->text);
    }
}
