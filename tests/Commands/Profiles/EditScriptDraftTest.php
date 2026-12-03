<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Scripts\Data\ScriptSource;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(EditScriptDraftCommand::class)]
final class EditScriptDraftTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['profile_draft_edits', 'profile_drafts', 'profile_draft_revisions'];

    public function test_a_stale_edit_moves_past_a_change_to_another_line_and_refuses_a_touched_line(): void
    {
        $key = ProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles()->savedProfileDraft($key, new ScriptSource("# α\n# β"));
        $initial = 1;

        $first = $this->journal->run(new EditScriptDraftCommand($key, new DraftReplacement($initial, 2, 'α', 'gamma')));
        $second = $this->journal->run(new EditScriptDraftCommand($key, new DraftReplacement($initial, 7, 'β', 'delta')));

        $this->assertSame([$first->workingVersion + 1, 1], [$second->workingVersion, $second->revision]);
        $this->assertSame("# gamma\n# delta", $second->source);
        $this->journal->assertRefused(
            ProfileDraftRefused::class,
            fn () => $this->journal->run(
                new EditScriptDraftCommand($key, new DraftReplacement($initial, 2, 'α', 'epsilon')),
            ),
        );
    }
}
