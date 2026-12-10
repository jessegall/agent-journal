<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Events\ProfileDraftChanged;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Data\ScriptSource;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(EditScriptDraftCommand::class)]
final class EditScriptDraftTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['profile_draft_edits', 'profile_drafts', 'profile_draft_revisions'];

    public function test_a_stale_edit_moves_past_a_change_to_another_line_and_refuses_a_touched_line(): void
    {
        $key = StartProfileKey::fromString('agent');
        $source = "# α\n# β";
        $this->journal->owner()->installProfiles()->savedProfileDraft($key, new ScriptSource($source));
        $initial = 1;

        $firstWord = 'gamma';
        $secondWord = 'delta';
        $firstEdit = new DraftReplacement($initial, 2, 'α', $firstWord);
        $secondEdit = new DraftReplacement($initial, 7, 'β', $secondWord);
        $first = $this->journal->run(new EditScriptDraftCommand($key, $firstEdit))->get();
        $second = $this->journal->run(new EditScriptDraftCommand($key, $secondEdit))->get();

        $this->assertSame([$first->workingVersion + 1, 1], [$second->workingVersion, $second->revision]);
        $edited = str_replace(['α', 'β'], [$firstWord, $secondWord], $source);
        $this->assertSame($edited, $second->source);
        $this->journal->assertRefused(
            ProfileDraftRefused::class,
            fn () => $this->journal->run(
                new EditScriptDraftCommand($key, new DraftReplacement($initial, 2, 'α', 'epsilon')),
            ),
        );
    }

    public function test_an_edit_notifies_only_the_editor_of_that_profile(): void
    {
        $key = StartProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles()->savedProfileDraft($key, new ScriptSource('# α'));
        Event::fake([ProfileDraftChanged::class]);
        $name = PageData::ProfileScript->eventNameFor('agent');

        $this->journal->run(new EditScriptDraftCommand($key, new DraftReplacement(1, 2, 'α', 'gamma')));

        Event::assertDispatched(
            ProfileDraftChanged::class,
            fn (ProfileDraftChanged $changed) => $changed->eventName() === $name,
        );
    }
}
