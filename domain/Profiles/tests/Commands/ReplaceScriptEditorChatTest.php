<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ReplaceScriptEditorChat\ReplaceScriptEditorChatCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

#[TestsCommand(ReplaceScriptEditorChatCommand::class)]
final class ReplaceScriptEditorChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::withChat();
    }

    public function test_replacing_a_dock_entry_retires_its_old_inbox(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $firstEditor = $this->journal->scriptEditorOf($profile);

        $second = $this->journal->asOwner(new ReplaceScriptEditorChatCommand($profile, $first))->get()->id;

        $secondEditor = $this->journal->scriptEditorOf($profile);
        $this->assertNotSame($first, $second);
        $this->assertNotNull($this->journal->scriptEditorBinding($firstEditor, $first)->removed_at);
        $this->assertNull($this->journal->scriptEditorBinding($secondEditor, $second)->removed_at);
    }
}
