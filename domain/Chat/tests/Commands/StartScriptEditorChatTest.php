<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Actors\ActorReference;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Inboxes\InboxMemberResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(StartScriptEditorChatCommand::class)]
final class StartScriptEditorChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_starting_an_existing_dock_entry_keeps_its_inbox(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $again = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $this->assertSame($first, $again);
        $binding = ScriptEditorBinding::locked()->findOrFail($first);
        $this->assertTrue(InboxMemberResolver::isAttached($binding->chat_id, ActorReference::forAgent($binding->agent_id))->resolve());
    }
}
