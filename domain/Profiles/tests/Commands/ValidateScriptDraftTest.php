<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Commands\ValidateScriptDraft\ValidateScriptDraftCommand;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(ValidateScriptDraftCommand::class)]
final class ValidateScriptDraftTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['profile_drafts', 'profile_draft_edits'];

    public function test_validation_names_the_working_version_and_keeps_invalid_text(): void
    {
        $key = StartProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles();
        $this->journal->run(new EditScriptDraftCommand($key, new DraftReplacement(0, 0, '', 'UNKNOWN')));

        $draft = $this->journal->run(new ValidateScriptDraftCommand($key, 1))->get();

        $this->assertSame('UNKNOWN', $draft->source);
        $this->assertNotEmpty($draft->diagnostics);
        $this->journal->assertRefused(
            ProfileDraftRefused::class,
            fn () => $this->journal->run(new ValidateScriptDraftCommand($key, 0)),
        );
    }
}
