<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Scripts\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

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
        $bindingId = $this->journal->openScriptEditor($profile);
        $editor = $this->journal->scriptEditorOf($profile);

        $this->journal->asSystem(new StopIdleScriptEditorCommand($editor->id, $bindingId, 0),
            'idle script editor',
        );

        $this->assertNull($this->journal->scriptEditorBinding($editor, $bindingId)->stopped_at);
    }

    public function test_a_due_timer_only_stops_the_binding_under_the_matching_agent(): void
    {
        $now = CarbonImmutable::now();
        $this->journal->useServerClockAt($now)
            ->owner()
            ->installProfiles()
            ->account('Editor account')
            ->signInAccount('Editor account')
            ->idleAgent('Another agent');
        $profile = StartProfileKey::fromString('agent');
        $bindingId = $this->journal->openScriptEditor($profile);
        $editor = $this->journal->scriptEditorOf($profile);
        $anotherAgent = $this->journal->agentCalled('Another agent');
        $binding = $this->journal->scriptEditorBinding($editor, $bindingId);
        $this->journal->moveServerClockTo($binding->due_at->addMinute());

        $this->journal->asSystem(new StopIdleScriptEditorCommand($anotherAgent->id, $bindingId, $binding->generation),
            'idle script editor',
        );
        $this->assertNull($this->journal->scriptEditorBinding($editor, $bindingId)->stopped_at);

        $this->journal->asSystem(new StopIdleScriptEditorCommand($editor->id, $bindingId, $binding->generation),
            'idle script editor',
        );
        $this->assertNotNull($this->journal->scriptEditorBinding($editor, $bindingId)->stopped_at);
    }
}
