<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use App\Sessions\Support\StartProfileKey;
use Domain\Scripts\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use Domain\Scripts\Models\ScriptEditorBinding;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

#[TestsCommand(StopIdleScriptEditorCommand::class)]
final class StopIdleScriptEditorTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    public function test_a_stale_timer_does_not_stop_the_current_dock_entry(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $id = $this->journal->openScriptEditor($profile);

        $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($id, 0),
        );

        $this->assertNull(ScriptEditorBinding::query()->acrossActors()->locked()->findOrFail($id)->stopped_at);
    }
}
