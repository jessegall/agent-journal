<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Scripts\Commands\StopScriptEditorBinding\StopScriptEditorBindingCommand;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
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
        return ProfileFixtureBoot::alongside();
    }

    public function test_the_binding_is_stopped(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $bindingId = $this->journal->openScriptEditor($profile);
        $agent = $this->journal->scriptEditorOf($profile);
        $stoppedAt = CarbonImmutable::now()->startOfSecond();
        $this->travelTo($stoppedAt);

        $this->journal->asSystem(new StopScriptEditorBindingCommand($agent->id, $bindingId));

        $binding = $this->journal->scriptEditorBinding($agent, $bindingId);

        $this->assertEquals($stoppedAt, $binding->stopped_at);
    }
}
