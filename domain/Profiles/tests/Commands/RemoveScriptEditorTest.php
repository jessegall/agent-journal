<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RemoveScriptEditor\RemoveScriptEditorCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

#[TestsCommand(RemoveScriptEditorCommand::class)]
final class RemoveScriptEditorTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::withChat();
    }

    public function test_removing_a_dock_entry_detaches_the_editor(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $firstEditor = $this->journal->scriptEditorOf($profile);

        $this->journal->asOwner(new RemoveScriptEditorCommand($profile, $first));

        $binding = $this->journal->scriptEditorBinding($firstEditor, $first);
        $this->assertNotNull($binding->removed_at);
        $this->assertFalse(InboxResolver::one($binding->chat_id)->resolve()->hasActiveMember($binding->owningActor()));
    }
}
