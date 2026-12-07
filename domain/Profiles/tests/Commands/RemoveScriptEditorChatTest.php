<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Actors\ActorReference;
use Domain\Scripts\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(RemoveScriptEditorChatCommand::class)]
final class RemoveScriptEditorChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    public function test_removing_a_dock_entry_detaches_the_editor(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $this->journal->asOwner(new RemoveScriptEditorChatCommand($profile, $first));

        $binding = ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($first);
        $this->assertNotNull($binding->removed_at);
        $this->assertFalse(InboxResolver::one($binding->chat_id)->resolve()->hasActiveMember($binding->owningActor()));
    }
}
