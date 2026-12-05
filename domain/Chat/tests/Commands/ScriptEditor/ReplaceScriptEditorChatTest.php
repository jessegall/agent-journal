<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\ScriptEditor;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ScriptEditorBinding;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\ReplaceScriptEditorChat\ReplaceScriptEditorChatCommand;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRows;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(ReplaceScriptEditorChatCommand::class)]
final class ReplaceScriptEditorChatTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_replacing_a_dock_entry_retires_its_old_inbox(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $first = $this->journal->asOwner(new StartScriptEditorChatCommand($profile));

        $second = $this->journal->asOwner(new ReplaceScriptEditorChatCommand($profile, $first));

        $this->assertNotSame($first, $second);
        $this->assertNotNull(ScriptEditorBinding::findLockedById($first)->removed_at);
        $this->assertNull(ScriptEditorBinding::findLockedById($second)->removed_at);
    }
}
