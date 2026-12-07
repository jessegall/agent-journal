<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\Profiles;

use App\Bus\Enums\CommandEntry;
use Domain\Scripts\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use Domain\Chat\ChatDomain;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(StopIdleScriptEditorCommand::class)]
final class StopIdleScriptEditorTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    public function test_a_stale_timer_does_not_stop_the_current_dock_entry(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = ProfileKey::fromString('agent');
        $id = $this->journal->asOwner(new StartScriptEditorChatCommand($profile))->get()->id;

        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($id, 0),
        );

        $this->assertNull(ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($id)->stopped_at);
    }
}
