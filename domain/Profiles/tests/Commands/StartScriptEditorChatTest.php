<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

#[TestsCommand(StartScriptEditorChatCommand::class)]
final class StartScriptEditorChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::withChat();
    }

    public function test_starting_an_existing_dock_entry_keeps_its_inbox(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $again = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $this->assertSame($first, $again);
        $editor = $this->journal->scriptEditorOf($profile);
        $binding = $this->journal->scriptEditorBinding($editor, $first);
        $this->assertTrue(InboxResolver::one($binding->chat_id)->resolve()->hasActiveMember($binding->owningActor()));
    }
}
