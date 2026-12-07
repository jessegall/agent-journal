<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Scripts\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\ReplaceScriptEditorChat\ReplaceScriptEditorChatCommand;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(ReplaceScriptEditorChatCommand::class)]
final class ReplaceScriptEditorChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    public function test_replacing_a_dock_entry_retires_its_old_inbox(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $second = $this->journal->asOwner(new ReplaceScriptEditorChatCommand($profile, $first))->get()->id;

        $this->assertNotSame($first, $second);
        $this->assertNotNull(ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($first)->removed_at);
        $this->assertNull(ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($second)->removed_at);
    }
}
