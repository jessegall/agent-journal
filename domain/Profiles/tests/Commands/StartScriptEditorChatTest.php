<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Sessions\Support\StartProfileKey;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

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
        $binding = ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($first);
        $this->assertTrue(InboxResolver::one($binding->chat_id)->resolve()->hasActiveMember($binding->owningActor()));
    }
}
