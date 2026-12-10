<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ReadScriptDraft\ReadScriptDraftCommand;
use Domain\Profiles\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(ReadScriptDraftCommand::class)]
final class ReadScriptDraftTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['profile_drafts', 'profile_draft_edits'];

    public function test_a_profile_without_a_draft_starts_at_both_zero_versions(): void
    {
        $this->journal->owner()->installProfiles();
        $draft = $this->journal->run(new ReadScriptDraftCommand(StartProfileKey::fromString('agent')))->get();

        $this->assertSame([0, 0, ''], [$draft->revision, $draft->workingVersion, $draft->source]);
    }
}
