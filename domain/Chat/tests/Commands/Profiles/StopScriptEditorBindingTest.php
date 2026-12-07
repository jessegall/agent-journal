<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\Profiles;

use App\Profiles\Commands\StopScriptEditorBinding\StopScriptEditorBindingCommand;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A stopped script editor binding has the time it stopped.
 */
#[TestsCommand(StopScriptEditorBindingCommand::class)]
final class StopScriptEditorBindingTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_the_binding_is_stopped(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $id = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $this->journal->asSystem(new StopScriptEditorBindingCommand($id));

        $this->assertNotNull(ScriptEditorBinding::locked()->findOrFail($id)->stopped_at);
    }
}
