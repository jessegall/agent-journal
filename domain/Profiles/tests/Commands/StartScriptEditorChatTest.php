<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Actors\ActorReference;
use Domain\Scripts\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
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
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    public function test_starting_an_existing_dock_entry_keeps_its_inbox(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;
        $again = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $this->assertSame($first, $again);
        $binding = ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($first);
        $this->assertTrue(InboxResolver::one($binding->chat_id)->resolve()->hasActiveMember($binding->owningActor()));
    }
}
